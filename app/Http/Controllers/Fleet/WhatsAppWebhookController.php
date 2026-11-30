<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\WebhookEvent;
use App\Services\DriverCommands;
use App\Services\Messaging\DriverMessenger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;

/** Meta WhatsApp Cloud API webhook: one URL for the verification handshake (GET) and messages (POST). */
class WhatsAppWebhookController extends Controller
{
    private function checkSecret(string $secret): void
    {
        abort_unless(hash_equals((string) config('messaging.webhook_secret'), $secret), 403);
    }

    /** Meta calls this once when you save the webhook in the developer dashboard. */
    public function verify(Request $request, string $secret): Response
    {
        $this->checkSecret($secret);

        // PHP turns "hub.mode" into "hub_mode" in query strings.
        $ok = $request->query('hub_mode') === 'subscribe'
            && hash_equals((string) config('messaging.whatsapp.verify_token'), (string) $request->query('hub_verify_token'));

        abort_unless($ok, 403);

        return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request, string $secret, DriverCommands $commands, DriverMessenger $messenger): JsonResponse
    {
        $this->checkSecret($secret);

        if ($appSecret = config('messaging.whatsapp.app_secret')) {
            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);
            abort_unless(hash_equals($expected, (string) $request->header('X-Hub-Signature-256')), 403);
        }

        $log = WebhookEvent::create(['source' => 'whatsapp', 'event' => 'message', 'payload' => $request->all()]);

        try {
            foreach ((array) $request->input('entry', []) as $entry) {
                foreach ((array) ($entry['changes'] ?? []) as $change) {
                    foreach ((array) ($change['value']['messages'] ?? []) as $msg) {
                        $text = $msg['text']['body'] ?? $msg['image']['caption'] ?? null;
                        $media = null;

                        if (($msg['type'] ?? '') === 'image' && ! empty($msg['image']['id'])) {
                            $media = $messenger->downloadMedia($msg['image']['id']);
                        }

                        $commands->handle('whatsapp', (string) ($msg['from'] ?? ''), $text, $media, $msg['id'] ?? null);
                    }
                }
            }
            $log->update(['processed' => true]);
        } catch (Throwable $e) {
            report($e);
            $log->update(['error' => Str::limit($e->getMessage(), 500)]);
        }

        // Always 200, otherwise Meta keeps retrying.
        return response()->json(['ok' => true]);
    }
}
