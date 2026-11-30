<?php

namespace App\Console\Commands;

use App\Models\WebhookEvent;
use App\Services\Mpesa\MpesaReconciler;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class ReplayWebhooks extends Command
{
    protected $signature = 'fleet:replay';

    protected $description = 'Re-process stored webhook events that failed earlier';

    public function handle(MpesaReconciler $reconciler): int
    {
        $events = WebhookEvent::where('processed', false)->whereIn('event', MpesaReconciler::EVENTS)->get();

        foreach ($events as $e) {
            try {
                $reconciler->process($e->event, $e->payload);
                $e->update(['processed' => true, 'error' => null]);
                $this->info("#{$e->id} {$e->event}: ok");
            } catch (Throwable $ex) {
                $e->update(['error' => Str::limit($ex->getMessage(), 500)]);
                $this->error("#{$e->id} {$e->event}: {$ex->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
