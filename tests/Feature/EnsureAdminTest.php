<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates the first manager from settings, and never a second one', function () {
    config(['fleet.admin' => ['name' => 'Owner', 'email' => 'Owner@Example.com', 'password' => 'a-strong-password']]);

    $this->artisan('fleet:ensure-admin')->assertSuccessful();
    $this->artisan('fleet:ensure-admin')->assertSuccessful();

    expect(User::where('role', 'manager')->count())->toBe(1);
    $manager = User::where('role', 'manager')->first();
    expect($manager->email)->toBe('owner@example.com')->and($manager->email_verified_at)->not->toBeNull();
});

it('refuses a weak password and creates nothing', function () {
    config(['fleet.admin' => ['name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'password']]);

    $this->artisan('fleet:ensure-admin')->assertFailed();

    expect(User::count())->toBe(0);
});

it('does nothing when no admin settings are provided', function () {
    config(['fleet.admin' => ['name' => 'Owner', 'email' => null, 'password' => null]]);

    $this->artisan('fleet:ensure-admin')->assertSuccessful();

    expect(User::count())->toBe(0);
});
