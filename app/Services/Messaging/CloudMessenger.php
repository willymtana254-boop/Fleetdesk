<?php

namespace App\Services\Messaging;

use App\Models\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Real senders: Meta WhatsApp Cloud API and Africa's Talking SMS.
 * A failure is recorded on the message (status=failed) instead of breaking the request.
 *
 * NOTE: WhatsApp only lets you send free-form text within 24h of the driver's last message.
 * To message a driver first (e.g. the trip link), use an approved template, or use SMS.
 */
class CloudMessenger implements DriverMessenger
{
    public function send(string $channel, string $phone, string $text, ?int $tripId = null): void
    {
        $message = Message::create([
            'channel' => $channel,
            'direction' => 'out',
            'phone' => $phone,
            'body' => $text,
            'trip_id' => $tripId,
            'status' => 'queued',
        ]);

        try {
            if ($channel === 'sms') {
                $this->sms($phone, $text);
            } else {
                $this->whatsapp($phone, $text);
            }
            $message->update(['status' => 'sent']);
        } catch (Throwable $e) {
            report($e);
            $message->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 500)]);
        }
    }

    public function downloadMedia(string $mediaId): ?array
    {
        $cfg = config('messaging.whatsapp');

        $meta = Http::withToken($cfg['token'])
            ->get("https://graph.facebook.com/{$cfg['graph_version']}/{$mediaId}")
            ->throw()
            ->json();

        if (empty($meta['url'])) {
            return null;
        }

        $file = Http::withToken($cfg['token'])->get($meta['url'])->throw();

        return ['bytes' => $file->body(), 'mime' => $meta['mime_type'] ?? 'image/jpeg'];
    }

    private function whatsapp(string $phone, string $text): void
    {
        $cfg = config('messaging.whatsapp');

        Http::withToken($cfg['token'])
            ->post("https://graph.facebook.com/{$cfg['graph_version']}/{$cfg['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'text',
                'text' => ['body' => $text, 'preview_url' => true],
            ])
            ->throw();
    }

    private function sms(string $phone, string $text): void
    {
        $cfg = config('messaging.sms');
        $host = $cfg['sandbox'] ? 'api.sandbox.africastalking.com' : 'api.africastalking.com';

        $payload = ['username' => $cfg['username'], 'to' => '+'.$phone, 'message' => $text];
        if (! empty($cfg['sender_id'])) {
            $payload['from'] = $cfg['sender_id'];
        }

        Http::withHeaders(['apiKey' => $cfg['api_key'], 'Accept' => 'application/json'])
            ->asForm()
            ->post("https://{$host}/version1/messaging", $payload)
            ->throw();
    }
}
