<?php

namespace App\Support;

class Money
{
    /** KES (as typed by a user) -> integer cents. Money is never stored as float. */
    public static function cents(float|int|string $kes): int
    {
        return (int) round(((float) $kes) * 100);
    }
}
