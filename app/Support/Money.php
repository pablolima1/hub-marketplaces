<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Valores monetários em BRL.
 *
 * Convenção do projeto: dinheiro é armazenado como inteiro em centavos
 * (ex.: R$ 1.234,56 => 123456), evitando erros de ponto flutuante.
 */
final class Money
{
    /**
     * 123456 => "R$ 1.234,56"
     */
    public static function format(?int $cents, bool $withSymbol = true): string
    {
        $cents ??= 0;
        $formatted = number_format(abs($cents) / 100, 2, ',', '.');
        $sign = $cents < 0 ? '-' : '';

        return $withSymbol ? "{$sign}R$ {$formatted}" : "{$sign}{$formatted}";
    }

    /**
     * Converte entrada do usuário ou número em centavos.
     *
     * "R$ 1.234,56" => 123456 | "1234,5" => 123450 | "1234.56" => 123456 | 12.5 => 1250 | "" => null
     */
    public static function toCents(string|int|float|null $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (int) round($value * 100);
        }

        $normalized = (string) preg_replace('/[^\d,.\-]/', '', $value);

        if (str_contains($normalized, ',')) {
            // Formato brasileiro: "." separa milhar e "," separa decimais.
            $normalized = str_replace(['.', ','], ['', '.'], $normalized);
        } elseif (preg_match('/^-?\d+\.\d{1,2}$/', $normalized) !== 1) {
            // Sem vírgula e sem casas decimais no padrão "0.00": pontos são de milhar.
            $normalized = str_replace('.', '', $normalized);
        }

        if (! is_numeric($normalized)) {
            return null;
        }

        return (int) round((float) $normalized * 100);
    }
}
