<?php

namespace App\Console\Commands;

use App\Services\Mpesa\DarajaGateway;
use Illuminate\Console\Command;

class RegisterMpesaUrls extends Command
{
    protected $signature = 'mpesa:register-urls';

    protected $description = 'Register the C2B validation/confirmation URLs with Safaricom (run once per shortcode)';

    public function handle(DarajaGateway $daraja): int
    {
        if (config('mpesa.driver') !== 'daraja') {
            $this->error('Set MPESA_DRIVER=daraja and your Daraja credentials first.');

            return self::FAILURE;
        }

        $this->line('Confirmation: '.$daraja->hook('c2b/confirmation'));
        $this->line(json_encode($daraja->registerUrls(), JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
