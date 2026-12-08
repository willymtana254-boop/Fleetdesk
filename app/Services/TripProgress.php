<?php

namespace App\Services;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\TripEvent;
use App\Models\User;
use Carbon\CarbonInterface;
use App\Services\Documents\DocumentSender;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The one place trip milestones are recorded (dashboard, driver link, WhatsApp, SMS).
 *
 * - Every event is logged, even a late one.
 * - The trip's status only moves forward, so an offline "LOADED" that arrives
 *   after "DELIVERED" is kept in the history but does not roll the trip back.
 * - A client_uuid makes retries from a flaky connection harmless.
 */
class TripProgress
{
    public function record(
        Trip $trip,
        TripStatus $status,
        string $source = 'dashboard',
        ?User $by = null,
        ?CarbonInterface $at = null,
        ?string $clientUuid = null,
        ?string $notes = null,
    ): TripEvent {
        if ($clientUuid && ($existing = TripEvent::where('client_uuid', $clientUuid)->first())) {
            return $existing;
        }

        $movedToDelivered = false;

        $event = DB::transaction(function () use ($trip, $status, $source, $by, $at, $clientUuid, $notes, &$movedToDelivered) {
            $event = $trip->events()->create([
                'status' => $status,
                'source' => $source,
                'occurred_at' => $at ?? now(),
                'client_uuid' => $clientUuid,
                'notes' => $notes,
                'created_by' => $by?->id,
            ]);

            $locked = Trip::whereKey($trip->id)->lockForUpdate()->first();

            if ($locked && $status->rank() > $locked->status->rank()) {
                $locked->forceFill([
                    'status' => $status,
                    'delivered_at' => $status === TripStatus::Delivered ? ($at ?? now()) : $locked->delivered_at,
                ])->save();

                $movedToDelivered = $status === TripStatus::Delivered;
            }

            return $event;
        });

        $trip->refresh();

        if ($movedToDelivered && config('fleet.auto_send_documents')) {
            try {
                app(DocumentSender::class)->send($trip, config('fleet.auto_send_channels'));
            } catch (Throwable $e) {
                report($e); // a failed email must never block the driver's update
            }
        }

        return $event;
    }
}
