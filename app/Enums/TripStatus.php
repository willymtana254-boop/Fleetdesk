<?php

namespace App\Enums;

enum TripStatus: string
{
    case Created = 'created';
    case Loaded = 'loaded';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::InTransit => 'In transit',
            default => ucfirst($this->value),
        };
    }

    /** Position in the lifecycle. A trip's status only ever moves to a higher rank. */
    public function rank(): int
    {
        return match ($this) {
            self::Created => 0,
            self::Loaded => 1,
            self::InTransit => 2,
            self::Delivered => 3,
            self::Closed => 4,
            self::Cancelled => 99,
        };
    }

    /** Statuses a dashboard user may move this trip to. */
    public function next(): array
    {
        return match ($this) {
            self::Created => [self::Loaded, self::Cancelled],
            self::Loaded => [self::InTransit, self::Cancelled],
            self::InTransit => [self::Delivered, self::Cancelled],
            self::Delivered => [self::Closed],
            default => [],
        };
    }
}
