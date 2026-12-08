<?php

use App\Enums\TripStatus;
use App\Models\BackhaulInterest;
use App\Models\BackhaulLoad;
use App\Models\Client;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

// These tests render Inertia pages. The Vite build on disk predates the new page files,
// so skip asset lookup: we are testing the data the page receives, not the compiled JS.
beforeEach(fn () => $this->withoutVite());

function boardUser(string $role): User
{
    $u = (new User)->forceFill([
        'name' => ucfirst($role).' '.Str::random(4), 'email' => $role.'-'.Str::lower(Str::random(8)).'@board.test',
        'phone' => '25472'.random_int(1000000, 9999999), 'role' => $role, 'company' => $role === 'broker' ? 'Rift Grain Ltd' : null,
        'password' => 'secret-password',
    ]);
    $u->save();

    return $u;
}

function boardLoad(User $broker, array $overrides = []): BackhaulLoad
{
    return BackhaulLoad::create([
        'posted_by' => $broker->id, 'origin' => 'Nairobi', 'destination' => 'Eldoret', 'cargo_kg' => 6000,
        'offered_fee' => 3_000_000, 'available_from' => today(), 'status' => 'open', ...$overrides,
    ]);
}

function boardOffer(BackhaulLoad $load, User $manager, int $feeCents = 2_800_000): BackhaulInterest
{
    return BackhaulInterest::create([
        'load_id' => $load->id, 'user_id' => $manager->id,
        'truck_id' => Truck::create(['plate' => 'K'.strtoupper(Str::random(6))])->id,
        'driver_id' => boardUser('driver')->id, 'fee' => $feeCents, 'status' => 'pending',
    ]);
}

it('lets a broker post a load but not a manager, driver or accountant', function () {
    $payload = ['origin' => 'Nairobi', 'destination' => 'Eldoret', 'cargo_kg' => 6000, 'available_from' => today()->toDateString(), 'offered_fee' => 30000];

    $this->actingAs(boardUser('broker'))->post('/board/loads', $payload)->assertRedirect();
    expect(BackhaulLoad::first()->offered_fee)->toBe(3_000_000);

    foreach (['manager', 'driver', 'accountant'] as $role) {
        $this->actingAs(boardUser($role))->post('/board/loads', $payload)->assertForbidden();
    }
});

it('keeps drivers and accountants off the board', function () {
    $this->actingAs(boardUser('driver'))->get('/board')->assertForbidden();
    $this->actingAs(boardUser('accountant'))->get('/board')->assertForbidden();
});

it('shows managers open loads only, hiding expired and booked ones', function () {
    $broker = boardUser('broker');
    boardLoad($broker, ['origin' => 'Kisumu']);
    boardLoad($broker, ['origin' => 'Old', 'available_from' => today()->subDays(10), 'available_until' => today()->subDay()]);
    boardLoad($broker, ['origin' => 'Booked', 'status' => 'matched']);

    $this->actingAs(boardUser('manager'))->get('/board')->assertInertia(fn (Assert $page) => $page
        ->component('fleet/board/index')
        ->has('loads', 1)
        ->where('loads.0.origin', 'Kisumu'));
});

it('flags loads that start where one of the fleet is arriving', function () {
    $broker = boardUser('broker');
    boardLoad($broker, ['origin' => 'Nairobi']);

    Trip::create([
        'origin' => 'Eldoret', 'destination' => 'nairobi', 'cargo_kg' => 5000, 'agreed_fee' => 1_000_000,
        'driver_id' => boardUser('driver')->id,
        'truck_id' => Truck::create(['plate' => 'KDG 123A'])->id,
        'client_id' => Client::create(['name' => 'Acme', 'phone' => '254722000000'])->id,
        'status' => TripStatus::InTransit,
    ]);

    $this->actingAs(boardUser('manager'))->get('/board')->assertInertia(fn (Assert $page) => $page
        ->where('loads.0.matches.0.plate', 'KDG 123A'));
});

it('lets a manager offer once per load', function () {
    $load = boardLoad(boardUser('broker'));
    $manager = boardUser('manager');
    $truck = Truck::create(['plate' => 'KAA 111A']);
    $driver = boardUser('driver');
    $offer = ['truck_id' => $truck->id, 'driver_id' => $driver->id, 'fee' => 28000, 'message' => 'Truck arrives Tuesday'];

    $this->actingAs($manager)->post("/board/loads/{$load->id}/interest", $offer)->assertRedirect();
    expect(BackhaulInterest::count())->toBe(1)->and(BackhaulInterest::first()->fee)->toBe(2_800_000);

    $this->actingAs($manager)->post("/board/loads/{$load->id}/interest", $offer)->assertSessionHasErrors('fee');
    expect(BackhaulInterest::count())->toBe(1);
});

it('turns an accepted offer into a trip and declines the others', function () {
    $broker = boardUser('broker');
    $load = boardLoad($broker);
    $winner = boardOffer($load, boardUser('manager'), 2_800_000);
    $loser = boardOffer($load, boardUser('manager'), 3_200_000);

    $this->actingAs($broker)->post("/board/interests/{$winner->id}/accept")->assertRedirect();

    $trip = Trip::first();
    expect($trip)->not->toBeNull()
        ->and($trip->trip_code)->toBe('TRP-000001')
        ->and($trip->agreed_fee)->toBe(2_800_000)
        ->and($trip->origin)->toBe('Nairobi')
        ->and($trip->driver_id)->toBe($winner->driver_id);
    expect($load->fresh()->status)->toBe('matched')->and($load->fresh()->matched_trip_id)->toBe($trip->id);
    expect($winner->fresh()->status)->toBe('accepted')->and($loser->fresh()->status)->toBe('declined');
    expect(Client::where('phone', $broker->phone)->exists())->toBeTrue();
});

it('will not book the same load twice or for someone else', function () {
    $broker = boardUser('broker');
    $load = boardLoad($broker);
    $a = boardOffer($load, boardUser('manager'));
    $b = boardOffer($load, boardUser('manager'));

    $this->actingAs(boardUser('broker'))->post("/board/interests/{$a->id}/accept")->assertForbidden();

    $this->actingAs($broker)->post("/board/interests/{$a->id}/accept")->assertRedirect();
    $this->actingAs($broker)->post("/board/interests/{$b->id}/accept")->assertStatus(422);
    expect(Trip::count())->toBe(1);
});

it('lets a broker cancel an open load and declines pending offers', function () {
    $broker = boardUser('broker');
    $load = boardLoad($broker);
    $offer = boardOffer($load, boardUser('manager'));

    $this->actingAs($broker)->post("/board/loads/{$load->id}/cancel")->assertRedirect();

    expect($load->fresh()->status)->toBe('cancelled')->and($offer->fresh()->status)->toBe('declined');
});

it('lets a manager create a verified broker account', function () {
    $this->actingAs(boardUser('manager'))->post('/brokers', [
        'name' => 'Jane Farmer', 'company' => 'Jane Farms', 'phone' => '0712345678', 'email' => 'Jane@Farms.test', 'password' => 'a-good-password',
    ])->assertRedirect();

    $broker = User::where('email', 'jane@farms.test')->first();
    expect($broker->role)->toBe('broker')->and($broker->phone)->toBe('254712345678')->and($broker->email_verified_at)->not->toBeNull();

    $this->actingAs(boardUser('broker'))->get('/brokers')->assertForbidden();
});
