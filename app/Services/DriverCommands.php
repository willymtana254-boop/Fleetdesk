<?php

namespace App\Services;

use App\Enums\TripStatus;
use App\Models\Message;
use App\Models\Trip;
use App\Models\User;
use App\Services\Messaging\DriverMessenger;
use App\Support\Phone;

/**
 * Understands what drivers type on WhatsApp / SMS:
 *   LOADED            LOADED TRP-000123
 *   TRANSIT           DELIVERED
 *   HELP / TRIPS      (a photo of the signed delivery note)
 */
class DriverCommands
{
    private const STATUS_WORDS = [
        'LOADED' => TripStatus::Loaded,
        'LOAD' => TripStatus::Loaded,
        'TRANSIT' => TripStatus::InTransit,
        'ENROUTE' => TripStatus::InTransit,
        'DEPARTED' => TripStatus::InTransit,
        'START' => TripStatus::InTransit,
        'DELIVERED' => TripStatus::Delivered,
        'DELIVER' => TripStatus::Delivered,
        'DONE' => TripStatus::Delivered,
    ];

    public function __construct(
        private DriverMessenger $messenger,
        private TripProgress $progress,
        private DeliveryNotes $notes,
    ) {}

    /**
     * @param  array{bytes: string, mime: string}|null  $media
     * @return string|null the reply that was sent (null if this was a duplicate webhook delivery)
     */
    public function handle(string $channel, string $from, ?string $text, ?array $media = null, ?string $externalId = null): ?string
    {
        if ($externalId && Message::where('external_id', $externalId)->exists()) {
            return null; // the provider retried a webhook we already handled
        }

        $phone = Phone::normalize($from) ?? $from;
        $driver = User::where('role', 'driver')->where('phone', $phone)->first();

        Message::create([
            'channel' => $channel,
            'direction' => 'in',
            'phone' => $phone,
            'body' => trim((string) $text) !== '' ? trim((string) $text) : ($media ? '[photo]' : ''),
            'external_id' => $externalId,
        ]);

        $reply = $driver
            ? $this->process($channel, $driver, trim((string) $text), $media)
            : 'This number is not registered as a driver. Please ask your manager to add you.';

        $this->messenger->send($channel, $phone, $reply);

        return $reply;
    }

    private function process(string $channel, User $driver, string $text, ?array $media): string
    {
        $upper = strtoupper($text);
        $code = preg_match('/TRP[\s\-]*0*(\d+)/', $upper, $m) ? (int) $m[1] : null;

        $status = null;
        foreach (preg_split('/[^A-Z]+/', $upper, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (isset(self::STATUS_WORDS[$word])) {
                $status = self::STATUS_WORDS[$word];
                break;
            }
        }

        if (! $status && ! $media) {
            return $this->help($driver);
        }

        $error = null;
        $trip = $this->resolveTrip(
            $driver,
            $code,
            $media && ! $status ? ['loaded', 'in_transit', 'delivered'] : ['created', 'loaded', 'in_transit'],
            $error,
        );
        if (! $trip) {
            return $error;
        }

        $lines = [];

        if ($status) {
            $this->progress->record($trip, $status, $channel, $driver);

            $lines[] = $trip->status->rank() > $status->rank()
                ? "ℹ️ {$trip->trip_code} is already {$trip->status->label()}."
                : "✅ {$trip->trip_code} ({$trip->origin} → {$trip->destination}) is now {$trip->status->label()}.";
        }

        if ($media) {
            $this->notes->store($trip, $media['bytes'], $media['mime'], $channel, $driver);
            $lines[] = "📎 Delivery note received for {$trip->trip_code}. Thank you!";
        }

        $hasNote = $trip->documents()->where('kind', 'delivery_note')->exists();

        $lines[] = match (true) {
            $trip->status === TripStatus::Loaded => 'Reply TRANSIT when you leave.',
            $trip->status === TripStatus::InTransit => 'Reply DELIVERED on arrival, then send a photo of the signed delivery note.',
            $trip->status === TripStatus::Delivered && ! $hasNote => 'Please send a photo of the signed delivery note.',
            default => '',
        };

        return trim(implode("\n", array_filter($lines)));
    }

    /** @param  list<string>  $statuses */
    private function resolveTrip(User $driver, ?int $code, array $statuses, ?string &$error): ?Trip
    {
        $mine = Trip::where('driver_id', $driver->id);

        if ($code) {
            $trip = (clone $mine)->where('trip_code', sprintf('TRP-%06d', $code))->first();

            if (! $trip) {
                $error = sprintf("I can't find trip TRP-%06d assigned to you. Reply HELP to see your trips.", $code);

                return null;
            }
            if (in_array($trip->status, [TripStatus::Closed, TripStatus::Cancelled], true)) {
                $error = "{$trip->trip_code} is {$trip->status->label()} and cannot be updated.";

                return null;
            }

            return $trip;
        }

        $trips = $mine->whereIn('status', $statuses)->orderBy('id')->get();

        if ($trips->isEmpty()) {
            $error = 'You have no active trips right now.';

            return null;
        }
        if ($trips->count() > 1) {
            $list = $trips->map(fn (Trip $t) => "{$t->trip_code} ({$t->origin} → {$t->destination})")->implode("\n");
            $error = "You have more than one trip:\n{$list}\nAdd the trip code, e.g. LOADED {$trips->first()->trip_code}";

            return null;
        }

        return $trips->first();
    }

    private function help(User $driver): string
    {
        $trips = Trip::where('driver_id', $driver->id)
            ->whereIn('status', ['created', 'loaded', 'in_transit'])
            ->orderBy('id')
            ->get();

        $list = $trips->isEmpty()
            ? 'You have no active trips right now.'
            : "Your trips:\n".$trips->map(fn (Trip $t) => "{$t->trip_code}: {$t->origin} → {$t->destination} ({$t->status->label()})")->implode("\n");

        return "Hi {$driver->name}.\n{$list}\n\nReply LOADED, TRANSIT or DELIVERED (add the trip code if you have more than one trip). Send a photo of the signed delivery note when you arrive.";
    }
}
