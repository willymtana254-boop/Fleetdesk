<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackhaulInterest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['fee' => 'integer'];
    }

    public function backhaulLoad(): BelongsTo
    {
        return $this->belongsTo(BackhaulLoad::class, 'load_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }
}
