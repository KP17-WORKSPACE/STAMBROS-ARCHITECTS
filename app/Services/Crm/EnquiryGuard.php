<?php

namespace App\Services\Crm;

use Illuminate\Support\Facades\Crypt;
use Throwable;

/** Time check for the public form: bots submit instantly or replay old tokens. */
class EnquiryGuard
{
    public const MIN_SECONDS = 2;

    public static function token(): string
    {
        return Crypt::encryptString((string) time());
    }

    public static function passes(?string $token): bool
    {
        try {
            $age = time() - (int) Crypt::decryptString((string) $token);
        } catch (Throwable $e) {
            return false;
        }

        return $age >= self::MIN_SECONDS && $age <= 86400;
    }
}
