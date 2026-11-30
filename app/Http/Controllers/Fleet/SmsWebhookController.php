<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\WebhookEvent;
use App\Services\DriverCommands;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/** Africa's Talking inbound SMS callback (works when the driver has no data at all). */
class SmsWebhookController extends Controller
{
    public function receive(Request $request, string $secret, DriverCommands $commands): JsonResponse
    {
        abort_unless(hash_equals((string) config('messaging.webhook_secret'), $secret), 403);

        $log = WebhookEvent::create(['source' => 'sms', 'event' => 'message', 'payload' => $request->all()]);

        try {
            $commands->handle('sms', (string) $request->input('from'), (string) $request->input('text'), null, $request->input('id'));
            $log->update(['processed' => true]);
        } catch (Throwable $e) {
            report($e);
            $log->update(['error' => Str::limit($e->getMessage(), 500)]);
        }

        return response()->json(['ok' => true]);
    }
}
