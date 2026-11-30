<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\WebhookEvent;
use App\Services\Mpesa\MpesaReconciler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class MpesaWebhookController extends Controller
{
    public function receive(Request $request, MpesaReconciler $reconciler, string $secret, string $event): JsonResponse
    {
        abort_unless(hash_equals((string) config('mpesa.webhook_secret'), $secret), 403);

        // Log first, process second: a failure can be replayed with `php artisan fleet:replay`.
        $log = WebhookEvent::create(['source' => 'mpesa', 'event' => $event, 'payload' => $request->all()]);

        if (in_array($event, MpesaReconciler::EVENTS, true)) {
            try {
                $reconciler->process($event, $request->all());
                $log->update(['processed' => true]);
            } catch (Throwable $e) {
                report($e);
                $log->update(['error' => Str::limit($e->getMessage(), 500)]);
            }
        }

        // Always acknowledge, otherwise Safaricom keeps retrying.
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
