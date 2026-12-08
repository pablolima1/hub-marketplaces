<?php

declare(strict_types=1);

namespace App\Support;

final class Cep
{
    public static function clean(?string $value): string
    {
        return (string) preg_replace('/\D/', '', (string) $value);
    }

    /**
     * 01310100 => "01310-100"
     */
    public static function format(?string $value): string
    {
        $digits = self::clean($value);

        return strlen($digits) === 8 ? substr($digits, 0, 5).'-'.substr($digits, 5) : (string) $value;
    }

    public static function isValid(?string $value): bool
    {
        return preg_match('/^\d{8}$/', self::clean($value)) === 1;
    }
}
