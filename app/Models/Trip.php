<?php

namespace App\Models;

use App\Enums\TripStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Trip extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => TripStatus::class,
            'cargo_kg' => 'integer',
            'agreed_fee' => 'integer',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Secret token behind the driver's no-login link.
        static::creating(function (Trip $trip) {
            $trip->driver_token ??= Str::random(40);
        });

        // TRP-000123 doubles as the M-Pesa account number clients pay against.
        static::created(function (Trip $trip) {
            $trip->updateQuietly(['trip_code' => sprintf('TRP-%06d', $trip->id)]);
        });
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(TripEvent::class)->orderBy('occurred_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->latest('id');
    }

    /** Link a driver opens on their phone: no login, no app to install. */
    public function driverUrl(): string
    {
        return url('/d/'.$this->driver_token);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** All amounts in cents. Only MATCHED transactions count. */
    public function summary(): array
    {
        $totals = DB::table('transactions')
            ->where('trip_id', $this->id)
            ->where('status', 'matched')
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $paid = (int) ($totals['client_payment'] ?? 0);
        $expenses = (int) (($totals['driver_disbursement'] ?? 0) + ($totals['fuel'] ?? 0) + ($totals['expense'] ?? 0));

        return [
            'agreed_fee' => $this->agreed_fee,
            'paid' => $paid,
            'outstanding' => $this->agreed_fee - $paid,
            'expenses' => $expenses,
            'profit' => $paid - $expenses,                        // cash basis
            'projected_profit' => $this->agreed_fee - $expenses,  // if client pays in full
        ];
    }
}
