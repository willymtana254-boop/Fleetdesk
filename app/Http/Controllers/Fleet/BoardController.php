<?php

namespace App\Http\Controllers\Fleet;

use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\BackhaulInterest;
use App\Models\BackhaulLoad;
use App\Models\Client;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use App\Services\Messaging\DriverMessenger;
use App\Services\TripProgress;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Backhaul (return-load) board.
 *  - brokers post loads and accept an offer
 *  - fleet managers browse loads and offer a truck + driver + price
 *  - an accepted offer becomes a normal Trip, so waybills, M-Pesa matching and the driver link just work
 */
class BoardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return $user->role === 'broker' ? $this->brokerView($user) : $this->managerView($request);
    }

    /* ---------------------------- views ---------------------------- */

    private function brokerView(User $user): Response
    {
        $loads = BackhaulLoad::where('posted_by', $user->id)
            ->with(['interests.user:id,name', 'interests.truck:id,plate', 'interests.driver:id,name', 'trip:id,trip_code,status'])
            ->latest('id')
            ->get();

        return Inertia::render('fleet/board/index', [
            'role' => 'broker',
            'myLoads' => $loads->map(fn (BackhaulLoad $l) => [
                ...$this->loadFields($l),
                'status' => $l->isExpired() ? 'expired' : $l->status,
                'trip' => $l->trip ? ['id' => $l->trip->id, 'trip_code' => $l->trip->trip_code, 'status' => $l->trip->status->value] : null,
                'interests' => $l->interests->sortByDesc('id')->map(fn (BackhaulInterest $i) => [
                    'id' => $i->id,
                    'status' => $i->status,
                    'fee' => $i->fee,
                    'message' => $i->message,
                    'from' => $i->user->name,
                    'truck' => $i->truck->plate,
                    'driver' => $i->driver->name,
                ])->values(),
            ])->values(),
        ]);
    }

    private function managerView(Request $request): Response
    {
        $user = $request->user();
        $origin = trim((string) $request->query('origin', ''));
        $destination = trim((string) $request->query('destination', ''));

        $loads = BackhaulLoad::open()
            ->with('poster:id,name,company,phone')
            ->when($origin !== '', fn ($q) => $q->whereLike('origin', "%{$origin}%"))
            ->when($destination !== '', fn ($q) => $q->whereLike('destination', "%{$destination}%"))
            ->latest('id')
            ->limit(100)
            ->get();

        $mine = BackhaulInterest::where('user_id', $user->id)->whereIn('load_id', $loads->pluck('id'))->latest('id')->get()->unique('load_id')->keyBy('load_id');

        // Trucks about to be empty: heading to, or recently arrived at, a destination.
        $returning = Trip::with('truck:id,plate')
            ->where(fn ($q) => $q->whereIn('status', ['loaded', 'in_transit'])
                ->orWhere(fn ($w) => $w->where('status', 'delivered')->where('delivered_at', '>=', now()->subDays(3))))
            ->get(['id', 'trip_code', 'destination', 'truck_id', 'status']);

        return Inertia::render('fleet/board/index', [
            'role' => 'manager',
            'filters' => ['origin' => $origin, 'destination' => $destination],
            'loads' => $loads->map(fn (BackhaulLoad $l) => [
                ...$this->loadFields($l),
                'poster' => [
                    'name' => $l->poster->company ?: $l->poster->name,
                    'contact' => $l->poster->name,
                    'phone' => $l->contact_phone ?: $l->poster->phone,
                ],
                'matches' => $returning
                    ->filter(fn (Trip $t) => strcasecmp(trim($t->destination), trim($l->origin)) === 0)
                    ->map(fn (Trip $t) => ['trip_code' => $t->trip_code, 'plate' => $t->truck->plate])
                    ->values(),
                'my_offer' => ($i = $mine->get($l->id)) ? ['status' => $i->status, 'fee' => $i->fee] : null,
            ])->values(),
            'myOffers' => BackhaulInterest::where('user_id', $user->id)
                ->with(['backhaulLoad:id,origin,destination,status', 'truck:id,plate', 'driver:id,name'])
                ->latest('id')->limit(30)->get()
                ->map(fn (BackhaulInterest $i) => [
                    'id' => $i->id,
                    'status' => $i->status,
                    'fee' => $i->fee,
                    'load' => ['origin' => $i->backhaulLoad->origin, 'destination' => $i->backhaulLoad->destination],
                    'truck' => $i->truck->plate,
                    'driver' => $i->driver->name,
                ])->values(),
            'trucks' => Truck::where('active', true)->orderBy('plate')->get(['id', 'plate', 'capacity_kg']),
            'drivers' => User::where('role', 'driver')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function loadFields(BackhaulLoad $l): array
    {
        return [
            'id' => $l->id,
            'origin' => $l->origin,
            'destination' => $l->destination,
            'cargo_kg' => $l->cargo_kg,
            'cargo_desc' => $l->cargo_desc,
            'offered_fee' => $l->offered_fee,
            'available_from' => $l->available_from->toDateString(),
            'available_until' => $l->available_until?->toDateString(),
            'notes' => $l->notes,
        ];
    }

    /* ------------------------ broker actions ------------------------ */

    public function storeLoad(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'origin' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'cargo_kg' => ['required', 'integer', 'min:1'],
            'cargo_desc' => ['nullable', 'string', 'max:160'],
            'offered_fee' => ['nullable', 'numeric', 'min:1'], // KES; empty = negotiable
            'available_from' => ['required', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        BackhaulLoad::create([
            ...$data,
            'offered_fee' => isset($data['offered_fee']) ? Money::cents($data['offered_fee']) : null,
            'contact_phone' => ! empty($data['contact_phone']) ? Phone::require($data['contact_phone'], 'contact_phone') : null,
            'posted_by' => $request->user()->id,
            'status' => 'open',
        ]);

        return back();
    }

    public function cancel(Request $request, BackhaulLoad $load): RedirectResponse
    {
        abort_unless($request->user()->role === 'manager' || $load->posted_by === $request->user()->id, 403);
        abort_unless($load->status === 'open', 422, 'Only open loads can be cancelled.');

        DB::transaction(function () use ($load) {
            $load->update(['status' => 'cancelled']);
            $load->interests()->where('status', 'pending')->update(['status' => 'declined']);
        });

        return back();
    }

    public function accept(Request $request, BackhaulInterest $interest, TripProgress $progress, DriverMessenger $messenger): RedirectResponse
    {
        $user = $request->user();

        $trip = DB::transaction(function () use ($interest, $user, $progress) {
            // Lock the load so two accepts cannot both win.
            $load = BackhaulLoad::whereKey($interest->load_id)->lockForUpdate()->firstOrFail();
            abort_unless($load->posted_by === $user->id, 403);
            abort_unless($load->status === 'open', 422, 'This load is already booked or closed.');

            $offer = BackhaulInterest::whereKey($interest->id)->lockForUpdate()->firstOrFail();
            abort_unless($offer->status === 'pending', 422, 'This offer is no longer pending.');

            $client = Client::firstOrCreate(
                ['phone' => Phone::normalize($user->phone) ?? $user->phone],
                ['name' => $user->company ?: $user->name, 'email' => $user->email],
            );

            $trip = Trip::create([
                'origin' => $load->origin,
                'destination' => $load->destination,
                'cargo_kg' => $load->cargo_kg,
                'agreed_fee' => $offer->fee,
                'driver_id' => $offer->driver_id,
                'truck_id' => $offer->truck_id,
                'client_id' => $client->id,
                'notes' => trim("Backhaul load #{$load->id}".($load->cargo_desc ? " · {$load->cargo_desc}" : '')),
                'created_by' => $offer->user_id,
                'status' => TripStatus::Created,
            ]);
            $progress->record($trip, TripStatus::Created, 'backhaul');

            $offer->update(['status' => 'accepted']);
            $load->interests()->where('id', '!=', $offer->id)->where('status', 'pending')->update(['status' => 'declined']);
            $load->update(['status' => 'matched', 'matched_trip_id' => $trip->id]);

            return $trip;
        });

        // Tell the fleet manager their offer won.
        $offerer = User::find($interest->user_id);
        if ($offerer && ($phone = Phone::normalize($offerer->phone))) {
            $messenger->send('sms', $phone, "Your offer was accepted: {$trip->origin} → {$trip->destination}. Trip {$trip->trip_code} has been created.", $trip->id);
        }

        return back();
    }

    public function decline(Request $request, BackhaulInterest $interest): RedirectResponse
    {
        abort_unless($interest->backhaulLoad->posted_by === $request->user()->id, 403);
        abort_unless($interest->status === 'pending', 422, 'This offer is no longer pending.');

        $interest->update(['status' => 'declined']);

        return back();
    }

    /* ----------------------- fleet-manager action ----------------------- */

    public function interest(Request $request, BackhaulLoad $load, DriverMessenger $messenger): RedirectResponse
    {
        abort_unless(BackhaulLoad::open()->whereKey($load->id)->exists(), 422, 'This load is no longer open.');

        $data = $request->validate([
            'truck_id' => ['required', 'exists:trucks,id'],
            'driver_id' => ['required', Rule::exists('users', 'id')->where('role', 'driver')],
            'fee' => ['required', 'numeric', 'min:1'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $alreadyPending = BackhaulInterest::where('load_id', $load->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            throw ValidationException::withMessages(['fee' => 'You already have a pending offer on this load.']);
        }

        $interest = BackhaulInterest::create([
            'load_id' => $load->id,
            'user_id' => $request->user()->id,
            'truck_id' => $data['truck_id'],
            'driver_id' => $data['driver_id'],
            'fee' => Money::cents($data['fee']),
            'message' => $data['message'] ?? null,
            'status' => 'pending',
        ]);

        // Tell the broker there is a new offer.
        $load->loadMissing('poster');
        if ($phone = Phone::normalize($load->poster->phone)) {
            $interest->loadMissing('truck');
            $messenger->send('sms', $phone, "New offer on your {$load->origin} → {$load->destination} load: truck {$interest->truck->plate} for KES ".number_format($interest->fee / 100).'. Open FleetDesk to accept or decline.');
        }

        return back();
    }
}
