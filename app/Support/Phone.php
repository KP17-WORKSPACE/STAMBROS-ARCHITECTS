<?php

namespace App\Support;

class Phone
{
    /** Last ten digits, so "+91 70382 29223" and "07038229223" match. */
    public static function key(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return strlen($digits) >= 7 ? substr($digits, -10) : null;
    }
}
