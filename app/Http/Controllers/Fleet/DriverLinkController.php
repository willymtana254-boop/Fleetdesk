<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\Messaging\DriverMessenger;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DriverLinkController extends Controller
{
    /** Text the driver their trip details and personal update link. */
    public function send(Request $request, Trip $trip, DriverMessenger $messenger): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', Rule::in(['whatsapp', 'sms'])]]);

        $trip->load('driver:id,name,phone', 'client:id,name');
        $phone = Phone::require($trip->driver->phone, 'channel');

        $messenger->send(
            $data['channel'],
            $phone,
            "Hi {$trip->driver->name}, new trip {$trip->trip_code}: {$trip->origin} → {$trip->destination}, {$trip->cargo_kg} kg for {$trip->client->name}.\nUpdate it here (works offline): {$trip->driverUrl()}",
            $trip->id,
        );

        return back();
    }
}
