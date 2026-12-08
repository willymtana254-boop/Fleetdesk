<?php

namespace App\Services\Documents;

use App\Mail\TripDocumentsMail;
use App\Models\Trip;
use App\Services\Messaging\DriverMessenger;
use App\Support\Phone;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/** Sends a trip's waybill and payment receipts to the client by email, WhatsApp or SMS. */
class DocumentSender
{
    public function __construct(private DriverMessenger $messenger) {}

    /**
     * @param  list<string>  $channels  email | whatsapp | sms
     * @return list<string> one line per channel describing what happened
     *
     * @throws ValidationException when a channel cannot be used (e.g. client has no email)
     */
    public function send(Trip $trip, array $channels): array
    {
        $trip->loadMissing('client');
        $client = $trip->client;

        $receipts = $trip->transactions()
            ->where('type', 'client_payment')
            ->where('status', 'matched')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $results = [];

        foreach ($channels as $channel) {
            if ($channel === 'email') {
                if (! $client->email) {
                    throw ValidationException::withMessages(['channel' => "{$client->name} has no email address on file."]);
                }
                Mail::to($client->email)->send(new TripDocumentsMail($trip, $receipts));
                $results[] = 'email: sent';

                continue;
            }

            if (in_array($channel, ['whatsapp', 'sms'], true)) {
                $phone = Phone::normalize($client->phone);
                if (! $phone) {
                    throw ValidationException::withMessages(['channel' => "{$client->name} has no valid phone number."]);
                }

                $lines = ['Waybill: '.URL::temporarySignedRoute('docs.waybill', now()->addDays(30), ['trip' => $trip->id])];
                foreach ($receipts as $tx) {
                    $lines[] = 'Receipt '.($tx->mpesa_receipt ?: "#{$tx->id}").': '.URL::temporarySignedRoute('docs.receipt', now()->addDays(30), ['transaction' => $tx->id]);
                }

                $this->messenger->send(
                    $channel,
                    $phone,
                    "Hello {$client->name}, your load {$trip->trip_code} ({$trip->origin} → {$trip->destination}) has been delivered.\n".implode("\n", $lines),
                    $trip->id,
                );
                $results[] = "{$channel}: sent";
            }
        }

        return $results;
    }
}
