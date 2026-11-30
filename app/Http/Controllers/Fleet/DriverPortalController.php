<?php

namespace App\Http\Controllers\Fleet;

use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\DeliveryNotes;
use App\Services\TripProgress;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * The driver's no-login page (/d/{token}). The token is the credential.
 * Updates are idempotent (client_uuid), so the phone can retry after being offline.
 */
class DriverPortalController extends Controller
{
    private function trip(string $token): Trip
    {
        return Trip::where('driver_token', $token)
            ->with(['truck:id,plate', 'client:id,name', 'driver:id,name'])
            ->firstOrFail();
    }

    public function show(string $token): Response
    {
        $trip = $this->trip($token);

        return response()
            ->view('driver.trip', ['token' => $token, 'payload' => [
                'token' => $token,
                'code' => $trip->trip_code,
                'status' => $trip->status->value,
                'origin' => $trip->origin,
                'destination' => $trip->destination,
                'cargo_kg' => $trip->cargo_kg,
                'client' => $trip->client->name,
                'plate' => $trip->truck->plate,
                'driver' => $trip->driver->name,
                'notes' => $trip->documents()->count(),
                'locked' => in_array($trip->status, [TripStatus::Closed, TripStatus::Cancelled], true),
            ]])
            ->header('Cache-Control', 'no-cache');
    }

    /** Lets the driver "Add to home screen" and open straight to this trip. */
    public function manifest(string $token): JsonResponse
    {
        $trip = $this->trip($token);

        return response()->json([
            'name' => "FleetDesk {$trip->trip_code}",
            'short_name' => $trip->trip_code,
            'start_url' => "/d/{$token}",
            'scope' => '/d/',
            'display' => 'standalone',
            'background_color' => '#0f172a',
            'theme_color' => '#0f172a',
        ])->header('Content-Type', 'application/manifest+json');
    }

    public function event(Request $request, string $token, TripProgress $progress): JsonResponse
    {
        $trip = $this->trip($token);

        $data = $request->validate([
            'status' => ['required', Rule::in(['loaded', 'in_transit', 'delivered'])],
            'client_uuid' => ['required', 'uuid'],
            'occurred_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (in_array($trip->status, [TripStatus::Closed, TripStatus::Cancelled], true)) {
            return response()->json(['ok' => false, 'error' => 'Trip is closed'], 409);
        }

        // Phone clocks can be wrong: never accept a time in the future.
        $at = isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now();
        if ($at->isFuture()) {
            $at = now();
        }

        $progress->record($trip, TripStatus::from($data['status']), 'pwa', $trip->driver, $at, $data['client_uuid'], $data['notes'] ?? null);

        return response()->json(['ok' => true, 'status' => $trip->status->value]);
    }

    public function photo(Request $request, string $token, DeliveryNotes $notes): JsonResponse
    {
        $trip = $this->trip($token);

        $request->validate([
            'photo' => ['required', 'image', 'max:10240'],
            'client_uuid' => ['required', 'uuid'],
        ]);

        $file = $request->file('photo');
        $notes->store($trip, $file->get(), $file->getMimeType() ?: 'image/jpeg', 'pwa', $trip->driver, $request->string('client_uuid')->toString());

        return response()->json(['ok' => true]);
    }
}
