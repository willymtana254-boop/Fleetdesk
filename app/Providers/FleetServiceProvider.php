<?php

namespace App\Providers;

use App\Services\Messaging\CloudMessenger;
use App\Services\Messaging\DriverMessenger;
use App\Services\Messaging\MockMessenger;
use App\Services\Mpesa\DarajaGateway;
use App\Services\Mpesa\MockMpesaGateway;
use App\Services\Mpesa\MpesaGateway;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class FleetServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MpesaGateway::class, fn () => config('mpesa.driver') === 'daraja'
            ? new DarajaGateway
            : new MockMpesaGateway);

        $this->app->bind(DriverMessenger::class, fn () => config('messaging.driver') === 'live'
            ? new CloudMessenger
            : new MockMessenger);
    }

    public function boot(): void
    {
        // Dashboard (session + CSRF)
        Route::middleware('web')->group(base_path('routes/fleet.php'));

        // Webhooks and the driver link: no session, no CSRF (they use secrets/tokens instead)
        Route::middleware('api')->group(base_path('routes/fleet-webhooks.php'));
    }
}
