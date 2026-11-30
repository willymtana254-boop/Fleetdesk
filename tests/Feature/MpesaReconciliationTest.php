<?php

use App\Enums\TxStatus;
use App\Models\Client;
use App\Models\Transaction;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use App\Services\Mpesa\MockMpesaGateway;
use App\Services\Mpesa\MpesaReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function fleetTrip(): Trip
{
    $driver = (new User)->forceFill([
        'name' => 'Driver', 'email' => 'd@example.test', 'phone' => '254711000009',
        'role' => 'driver', 'password' => 'secret-password',
    ]);
    $driver->save();

    return Trip::create([
        'origin' => 'Eldoret', 'destination' => 'Nairobi', 'cargo_kg' => 5000, 'agreed_fee' => 1_000_000,
        'driver_id' => $driver->id,
        'truck_id' => Truck::create(['plate' => 'KAA 111A'])->id,
        'client_id' => Client::create(['name' => 'Acme', 'phone' => '254722000000'])->id,
    ]);
}

it('assigns TRP-000001 style trip codes', function () {
    expect(fleetTrip()->fresh()->trip_code)->toBe('TRP-000001');
});

it('matches a payment to the trip by account reference and is idempotent', function () {
    $trip = fleetTrip();
    $payload = MockMpesaGateway::c2bPayload($trip->fresh()->trip_code, 400_000);

    $reconciler = app(MpesaReconciler::class);
    $reconciler->handleC2B($payload);
    $reconciler->handleC2B($payload); // Daraja retry

    expect(Transaction::count())->toBe(1);
    expect($trip->summary())->toMatchArray(['paid' => 400_000, 'outstanding' => 600_000]);
});

it('tolerates sloppy account references', function () {
    $trip = fleetTrip();

    foreach (['trp1', 'TRP 000001', ' trp-000001 '] as $ref) {
        expect(app(MpesaReconciler::class)->findTrip($ref)?->id)->toBe($trip->id);
    }
});

it('sends unknown references to the review queue', function () {
    fleetTrip();

    $tx = app(MpesaReconciler::class)->handleC2B(MockMpesaGateway::c2bPayload('hello', 100_000));

    expect($tx->status)->toBe(TxStatus::Unmatched)->and($tx->trip_id)->toBeNull();
});

it('rejects webhooks with the wrong secret', function () {
    $this->postJson('/hooks/pay/wrong-secret/c2b/confirmation', [])->assertForbidden();
});

it('accepts and processes a webhook with the right secret', function () {
    $trip = fleetTrip();
    $secret = config('mpesa.webhook_secret');

    $this->postJson("/hooks/pay/{$secret}/c2b/confirmation", MockMpesaGateway::c2bPayload($trip->fresh()->trip_code, 250_000))
        ->assertOk()
        ->assertJson(['ResultCode' => 0]);

    expect($trip->summary()['paid'])->toBe(250_000);
});
