<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Creates the first manager on a fresh production database, so you never need
 * demo accounts or a shell on the server. Does nothing once a manager exists.
 */
class EnsureAdmin extends Command
{
    protected $signature = 'fleet:ensure-admin';

    protected $description = 'Create the first manager from FLEET_ADMIN_* settings if no manager exists';

    public function handle(): int
    {
        if (User::where('role', 'manager')->exists()) {
            $this->info('A manager already exists. Nothing to do.');

            return self::SUCCESS;
        }

        $cfg = config('fleet.admin');

        if (empty($cfg['email']) || empty($cfg['password'])) {
            $this->warn('No manager exists yet. Set FLEET_ADMIN_EMAIL and FLEET_ADMIN_PASSWORD to create one.');

            return self::SUCCESS;
        }

        $weak = strlen($cfg['password']) < 10 || in_array(strtolower($cfg['password']), ['password', '1234567890', 'changeme123'], true);
        if ($weak) {
            $this->error('FLEET_ADMIN_PASSWORD is too weak. Use at least 10 characters.');

            return self::FAILURE;
        }

        (new User)->forceFill([
            'name' => $cfg['name'] ?: 'Fleet Manager',
            'email' => strtolower($cfg['email']),
            'role' => 'manager',
            'password' => $cfg['password'],
            'email_verified_at' => now(),
        ])->save();

        $this->info("Manager {$cfg['email']} created.");

        return self::SUCCESS;
    }
}
