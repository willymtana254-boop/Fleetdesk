<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Stores photos of signed delivery notes against a trip. */
class DeliveryNotes
{
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/heic' => 'heic',
    ];

    public function store(Trip $trip, string $bytes, string $mime, string $source, ?User $by = null, ?string $clientUuid = null): Document
    {
        if ($clientUuid && ($existing = Document::where('client_uuid', $clientUuid)->first())) {
            return $existing;
        }

        $ext = self::EXTENSIONS[$mime] ?? 'jpg';
        $path = "delivery-notes/{$trip->id}/".Str::uuid().".{$ext}";
        Storage::disk('public')->put($path, $bytes);

        return Document::create([
            'trip_id' => $trip->id,
            'kind' => 'delivery_note',
            'path' => $path,
            'mime' => $mime,
            'source' => $source,
            'client_uuid' => $clientUuid,
            'created_by' => $by?->id,
        ]);
    }
}
