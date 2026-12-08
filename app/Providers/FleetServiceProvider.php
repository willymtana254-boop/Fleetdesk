<?php

namespace App\Providers;

use App\Services\Messaging\CloudMessenger;
use App\Services\Messaging\DriverMessenger;
use App\Services\Messaging\MockMessenger;
use App\Services\Mpesa\DarajaGateway;
use App\Services\Mpesa\MockMpesaGateway;
use App\Services\Mpesa\MpesaGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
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
        // Behind a host's HTTPS proxy (Render, etc.) the app must trust the forwarded headers,
        // otherwise it thinks the request is plain http: wrong links, and signed waybill links that fail.
        if ($this->app->environment('production')) {
            Request::setTrustedProxies(
                ['*'],
                Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
            );
            URL::forceScheme('https');
        }

        // Dashboard (session + CSRF)
        Route::middleware('web')->group(base_path('routes/fleet.php'));

        // Webhooks and the driver link: no session, no CSRF (they use secrets/tokens instead)
        Route::middleware('api')->group(base_path('routes/fleet-webhooks.php'));
    }
}
