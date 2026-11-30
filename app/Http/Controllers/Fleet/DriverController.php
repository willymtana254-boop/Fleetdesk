<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DriverController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('fleet/drivers', [
            'items' => User::where('role', 'driver')->orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $phone = Phone::require($data['phone']);
        if (User::where('phone', $phone)->exists()) {
            return back()->withErrors(['phone' => 'A user with this phone number already exists.']);
        }

        // Drivers log in via WhatsApp / magic link in Phase 3, so they get a placeholder email and random password.
        (new User)->forceFill([
            'name' => $data['name'],
            'email' => "driver-{$phone}@fleetdesk.local",
            'phone' => $phone,
            'role' => 'driver',
            'password' => Str::random(40),
            'email_verified_at' => now(),
        ])->save();

        return back();
    }

    public function destroy(User $driver): RedirectResponse
    {
        abort_unless($driver->role === 'driver', 404);
        abort_if(Trip::where('driver_id', $driver->id)->exists(), 422, 'This driver has trips and cannot be deleted.');
        $driver->delete();

        return back();
    }
}
