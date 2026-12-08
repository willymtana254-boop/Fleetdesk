<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BackhaulLoad extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'cargo_kg' => 'integer',
            'offered_fee' => 'integer',
            'available_from' => 'date',
            'available_until' => 'date',
        ];
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function interests(): HasMany
    {
        return $this->hasMany(BackhaulInterest::class, 'load_id');
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'matched_trip_id');
    }

    /** Still bookable: status open and not past its "available until" date. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open')
            ->where(fn ($w) => $w->whereNull('available_until')->orWhereDate('available_until', '>=', today()));
    }

    public function isExpired(): bool
    {
        return $this->status === 'open' && $this->available_until !== null && $this->available_until->lt(today());
    }
}
