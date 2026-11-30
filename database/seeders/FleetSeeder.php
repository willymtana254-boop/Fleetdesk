<?php

namespace Database\Seeders;

use App\Enums\TripStatus;
use App\Models\Client;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use App\Services\TripProgress;
use Illuminate\Database\Seeder;

class FleetSeeder extends Seeder
{
    public function run(TripProgress $progress): void
    {
        $user = function (string $email, string $name, string $role, string $phone): User {
            $u = User::firstOrNew(['email' => $email]);
            $u->forceFill([
                'name' => $name,
                'role' => $role,
                'phone' => $phone,
                'password' => 'password',
                'email_verified_at' => now(),
            ])->save();

            return $u;
        };

        $manager = $user('manager@fleetdesk.test', 'Fleet Manager', 'manager', '254711000001');
        $user('accountant@fleetdesk.test', 'Accountant', 'accountant', '254711000002');
        $driver = $user('driver1@fleetdesk.test', 'Kiprop Rono', 'driver', '254711000003');
        $user('driver2@fleetdesk.test', 'Wanjala Barasa', 'driver', '254711000004');

        $truck = Truck::firstOrCreate(['plate' => 'KDG 123A'], ['make' => 'Isuzu FRR', 'capacity_kg' => 8000]);
        Truck::firstOrCreate(['plate' => 'KDK 456B'], ['make' => 'Scania P340', 'capacity_kg' => 28000]);

        $client = Client::firstOrCreate(['name' => 'Rift Valley Grain Co.'], ['phone' => '254722000111', 'email' => 'accounts@rvgrain.test']);

        if (Trip::count() === 0) {
            $trip = Trip::create([
                'origin' => 'Eldoret',
                'destination' => 'Nairobi',
                'cargo_kg' => 7500,
                'agreed_fee' => 4_500_000, // KES 45,000
                'driver_id' => $driver->id,
                'truck_id' => $truck->id,
                'client_id' => $client->id,
                'status' => TripStatus::Created,
                'created_by' => $manager->id,
            ]);
            $progress->record($trip, TripStatus::Created, 'dashboard', $manager);
        }
    }
}
