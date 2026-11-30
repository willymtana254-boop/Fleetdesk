<?php

namespace App\Services\Messaging;

interface DriverMessenger
{
    /** Send a text to a driver on "whatsapp" or "sms" and keep a copy in the messages table. */
    public function send(string $channel, string $phone, string $text, ?int $tripId = null): void;

    /** Download an inbound WhatsApp media file. Returns ['bytes' => ..., 'mime' => ...] or null. */
    public function downloadMedia(string $mediaId): ?array;
}
