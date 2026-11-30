<?php

namespace App\Console\Commands;

use App\Models\WebhookEvent;
use App\Services\Mpesa\MockMpesaGateway;
use App\Services\Mpesa\MpesaReconciler;
use App\Support\Money;
use Illuminate\Console\Command;

class SimulatePayment extends Command
{
    protected $signature = 'mpesa:simulate {ref : Account number typed by the payer, e.g. TRP-000001} {amount : KES}';

    protected $description = 'Simulate a Paybill/Till payment (mock driver, no Safaricom account needed)';

    public function handle(MpesaReconciler $reconciler): int
    {
        $payload = MockMpesaGateway::c2bPayload($this->argument('ref'), Money::cents($this->argument('amount')));

        $log = WebhookEvent::create(['source' => 'mpesa', 'event' => 'c2b.confirmation', 'payload' => $payload]);
        $tx = $reconciler->handleC2B($payload);
        $log->update(['processed' => true]);

        $this->info("{$tx->mpesa_receipt}: {$tx->status->value}".($tx->trip_id ? " -> trip #{$tx->trip_id}" : ' (needs review)'));

        return self::SUCCESS;
    }
}
