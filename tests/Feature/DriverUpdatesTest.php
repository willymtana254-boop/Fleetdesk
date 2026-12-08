<?php

use App\Enums\TripStatus;
use App\Models\Client;
use App\Models\Document;
use App\Models\Message;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use App\Services\DriverCommands;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

function driverUser(string $phone = '254711000009'): User
{
    $driver = (new User)->forceFill([
        'name' => 'Kiprop Rono', 'email' => "driver{$phone}@example.test", 'phone' => $phone,
        'role' => 'driver', 'password' => 'secret-password',
    ]);
    $driver->save();

    return $driver;
}

function driverTrip(?User $driver = null): Trip
{
    return Trip::create([
        'origin' => 'Eldoret', 'destination' => 'Nairobi', 'cargo_kg' => 5000, 'agreed_fee' => 1_000_000,
        'driver_id' => ($driver ?? driverUser())->id,
        'truck_id' => Truck::create(['plate' => 'K'.strtoupper(Str::random(6))])->id,
        'client_id' => Client::create(['name' => 'Acme', 'phone' => '254722000000'])->id,
    ]);
}

it('marks the trip loaded from a WhatsApp command and replies', function () {
    $trip = driverTrip();

    app(DriverCommands::class)->handle('whatsapp', '254711000009', 'loaded');

    expect($trip->fresh()->status)->toBe(TripStatus::Loaded);
    expect(Message::where('direction', 'out')->where('phone', '254711000009')->exists())->toBeTrue();
});

it('does not talk to numbers that are not registered drivers', function () {
    $reply = app(DriverCommands::class)->handle('sms', '254799999999', 'LOADED');

    expect($reply)->toContain('not registered');
});

it('never moves a trip backwards', function () {
    $trip = driverTrip();
    $commands = app(DriverCommands::class);

    $commands->handle('whatsapp', '254711000009', 'DELIVERED');
    $commands->handle('whatsapp', '254711000009', 'LOADED'); // late message

    expect($trip->fresh()->status)->toBe(TripStatus::Delivered);
});

it('asks for the trip code when a driver has several active trips', function () {
    $driver = driverUser();
    $a = driverTrip($driver);
    $b = driverTrip($driver);
    $commands = app(DriverCommands::class);

    $reply = $commands->handle('whatsapp', '254711000009', 'LOADED');
    expect($reply)->toContain($a->fresh()->trip_code)->and($a->fresh()->status)->toBe(TripStatus::Created);

    $commands->handle('whatsapp', '254711000009', 'LOADED '.$b->fresh()->trip_code);
    expect($b->fresh()->status)->toBe(TripStatus::Loaded)->and($a->fresh()->status)->toBe(TripStatus::Created);
});

it('ignores a WhatsApp message it already handled (webhook retry)', function () {
    driverTrip();
    $commands = app(DriverCommands::class);

    $commands->handle('whatsapp', '254711000009', 'LOADED', null, 'wamid.ABC');
    $second = $commands->handle('whatsapp', '254711000009', 'LOADED', null, 'wamid.ABC');

    expect($second)->toBeNull();
    expect(Message::where('direction', 'in')->count())->toBe(1);
});

it('accepts driver-link updates idempotently and out of order', function () {
    $trip = driverTrip();
    $token = $trip->fresh()->driver_token;
    $deliveredId = (string) Str::uuid();

    $this->postJson("/d/{$token}/events", ['status' => 'delivered', 'client_uuid' => $deliveredId])->assertOk();
    $this->postJson("/d/{$token}/events", ['status' => 'loaded', 'client_uuid' => (string) Str::uuid()])->assertOk(); // older, arrives late
    $this->postJson("/d/{$token}/events", ['status' => 'delivered', 'client_uuid' => $deliveredId])->assertOk();     // retry

    expect($trip->fresh()->status)->toBe(TripStatus::Delivered);
    // delivered + the late loaded. The helper creates the trip directly, so there is no "created" event,
    // and the retry of the delivered update added nothing.
    expect($trip->events()->count())->toBe(2);
});

it('shows the driver page only for a valid token', function () {
    $trip = driverTrip();

    $this->get('/d/'.$trip->fresh()->driver_token)->assertOk()->assertSee($trip->fresh()->trip_code);
    $this->get('/d/not-a-real-token')->assertNotFound();
});

it('stores a delivery-note photo once even if it is uploaded twice', function () {
    Storage::fake('public');
    $trip = driverTrip();
    $token = $trip->fresh()->driver_token;
    $uuid = (string) Str::uuid();

    foreach ([1, 2] as $_) {
        $this->post("/d/{$token}/photo", [
            'photo' => UploadedFile::fake()->createWithContent('note.png', base64_decode(PNG_1X1)),
            'client_uuid' => $uuid,
        ], ['Accept' => 'application/json'])->assertOk();
    }

    expect(Document::count())->toBe(1);
    Storage::disk('public')->assertExists(Document::first()->path);
});

it('handles a WhatsApp Cloud API webhook payload', function () {
    $trip = driverTrip();
    $secret = config('messaging.webhook_secret');

    $this->postJson("/hooks/chat/{$secret}", ['entry' => [['changes' => [['value' => ['messages' => [
        ['id' => 'wamid.1', 'from' => '254711000009', 'type' => 'text', 'text' => ['body' => 'TRANSIT']],
    ]]]]]]])->assertOk();

    expect($trip->fresh()->status)->toBe(TripStatus::InTransit);
    $this->postJson('/hooks/chat/wrong-secret', [])->assertForbidden();
});
