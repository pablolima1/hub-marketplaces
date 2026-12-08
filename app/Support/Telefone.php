<?php

declare(strict_types=1);

namespace App\Support;

final class Telefone
{
    public static function clean(?string $value): string
    {
        return (string) preg_replace('/\D/', '', (string) $value);
    }

    /**
     * 11912345678 => "(11) 91234-5678" | 1132345678 => "(11) 3234-5678"
     */
    public static function format(?string $value): string
    {
        $digits = self::clean($value);

        return match (strlen($digits)) {
            11 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7)),
            10 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6)),
            default => (string) $value,
        };
    }

    /**
     * Celular (11 dígitos, começando com 9 após o DDD) ou fixo (10 dígitos).
     */
    public static function isValid(?string $value): bool
    {
        return preg_match('/^[1-9]{2}(9\d{8}|[2-8]\d{7})$/', self::clean($value)) === 1;
    }
}
