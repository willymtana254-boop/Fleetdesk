<?php

namespace App\Http\Controllers\Fleet;

use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use App\Services\FleetStats;
use App\Services\Mpesa\MockMpesaGateway;
use App\Services\Mpesa\MpesaGateway;
use App\Services\TripProgress;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TripController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $trips = Trip::query()
            ->with(['driver:id,name,phone', 'truck:id,plate', 'client:id,name'])
            ->withSum(['transactions as paid_cents' => fn ($t) => $t->where('type', 'client_payment')->where('status', 'matched')], 'amount')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            // whereLike is case-insensitive on every driver (ILIKE on PostgreSQL); plain `like` is case-sensitive there.
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->whereLike('trip_code', "%{$q}%")
                    ->orWhereLike('origin', "%{$q}%")
                    ->orWhereLike('destination', "%{$q}%")
                    ->orWhereHas('truck', fn ($t) => $t->whereLike('plate', "%{$q}%"))
                    ->orWhereHas('client', fn ($c) => $c->whereLike('name', "%{$q}%"));
            }))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            // Some databases return SUM() as a numeric string; make it a real integer for the frontend.
            ->through(function (Trip $trip) {
                $trip->paid_cents = (int) $trip->paid_cents;

                return $trip;
            });

        return Inertia::render('fleet/trips/index', [
            'stats' => FleetStats::overview(),
            'trips' => $trips,
            'filters' => ['q' => $q, 'status' => $status],
            'statuses' => collect(TripStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
            'canManage' => $request->user()->role === 'manager',
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('fleet/trips/create', [
            'drivers' => User::where('role', 'driver')->orderBy('name')->get(['id', 'name', 'phone']),
            'trucks' => Truck::where('active', true)->orderBy('plate')->get(['id', 'plate', 'capacity_kg']),
            'clients' => Client::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request, TripProgress $progress): RedirectResponse
    {
        $data = $request->validate([
            'origin' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'cargo_kg' => ['required', 'integer', 'min:1'],
            'agreed_fee' => ['required', 'numeric', 'min:1'], // KES
            'driver_id' => ['required', Rule::exists('users', 'id')->where('role', 'driver')],
            'truck_id' => ['required', 'exists:trucks,id'],
            'client_id' => ['required', 'exists:clients,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $trip = Trip::create([
            ...$data,
            'agreed_fee' => Money::cents($data['agreed_fee']),
            'status' => TripStatus::Created,
            'created_by' => $request->user()->id,
        ]);

        $progress->record($trip, TripStatus::Created, 'dashboard', $request->user());

        return redirect()->route('trips.show', $trip);
    }

    public function show(Request $request, Trip $trip, MpesaGateway $mpesa): Response
    {
        $trip->load(['driver:id,name,phone', 'truck:id,plate,capacity_kg', 'client:id,name,phone,email', 'documents']);

        return Inertia::render('fleet/trips/show', [
            'trip' => $trip,
            'summary' => $trip->summary(),
            'events' => $trip->events()->with('user:id,name')->get(),
            'transactions' => $trip->transactions()->latest('id')->get(),
            'nextStatuses' => collect($trip->status->next())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->values(),
            'canManage' => $request->user()->role === 'manager',
            'isMock' => $mpesa instanceof MockMpesaGateway,
            'driverLink' => $trip->driverUrl(),
            'documents' => $trip->documents->map(fn ($d) => [
                'id' => $d->id,
                'kind' => $d->kind,
                'source' => $d->source,
                'url' => Storage::disk('public')->url($d->path),
                'created_at' => $d->created_at,
            ])->values(),
        ]);
    }

    public function updateStatus(Request $request, Trip $trip, TripProgress $progress): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(TripStatus::class)]]);
        $target = TripStatus::from($data['status']);

        abort_unless(in_array($target, $trip->status->next(), true), 422, 'That status change is not allowed.');

        $progress->record($trip, $target, 'dashboard', $request->user());

        return back();
    }
}
