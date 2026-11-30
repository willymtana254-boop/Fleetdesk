<?php

namespace App\Services\Messaging;

use App\Models\Message;

/** Stores outbound messages only, so you can see what drivers would receive. */
class MockMessenger implements DriverMessenger
{
    public function send(string $channel, string $phone, string $text, ?int $tripId = null): void
    {
        Message::create([
            'channel' => $channel,
            'direction' => 'out',
            'phone' => $phone,
            'body' => $text,
            'trip_id' => $tripId,
            'status' => 'mock',
        ]);
    }

    public function downloadMedia(string $mediaId): ?array
    {
        return null;
    }
}
