<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class Phone
{
    /** Normalise Kenyan numbers to 2547XXXXXXXX / 2541XXXXXXXX, or null if invalid. */
    public static function normalize(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $d = preg_replace('/\D+/', '', $raw);

        if (strlen($d) === 12 && str_starts_with($d, '254')) {
            return $d;
        }
        if (strlen($d) === 10 && $d[0] === '0') {
            return '254'.substr($d, 1);
        }
        if (strlen($d) === 9 && in_array($d[0], ['7', '1'], true)) {
            return '254'.$d;
        }

        return null;
    }

    public static function require(?string $raw, string $field = 'phone'): string
    {
        return self::normalize($raw) ?? throw ValidationException::withMessages([
            $field => 'Enter a valid Kenyan phone number, e.g. 0712 345 678.',
        ]);
    }
}
