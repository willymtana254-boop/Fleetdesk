<?php

namespace App\Models;

use App\Enums\TxStatus;
use App\Enums\TxType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => TxType::class,
            'status' => TxStatus::class,
            'amount' => 'integer',
            'raw_payload' => 'array',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
