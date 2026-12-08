<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Limpeza, validação e formatação de CPF e CNPJ.
 *
 * O CNPJ aceita o formato alfanumérico (IN RFB nº 2.229/2024, em vigor desde
 * julho de 2026): as 12 primeiras posições podem conter letras maiúsculas e os
 * 2 dígitos verificadores continuam numéricos.
 */
final class Documento
{
    /**
     * Remove máscara e espaços, mantendo apenas [0-9A-Z] em maiúsculas.
     */
    public static function clean(?string $value): string
    {
        return (string) preg_replace('/[^0-9A-Z]/', '', mb_strtoupper((string) $value));
    }

    public static function isCpf(?string $value): bool
    {
        $cpf = self::clean($value);

        if (preg_match('/^\d{11}$/', $cpf) !== 1 || preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        for ($position = 9; $position < 11; $position++) {
            $sum = 0;

            for ($i = 0; $i < $position; $i++) {
                $sum += (int) $cpf[$i] * (($position + 1) - $i);
            }

            $digit = ($sum * 10) % 11 % 10;

            if ((int) $cpf[$position] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public static function isCnpj(?string $value): bool
    {
        $cnpj = self::clean($value);

        if (preg_match('/^[0-9A-Z]{12}\d{2}$/', $cnpj) !== 1 || preg_match('/^(\d)\1{13}$/', $cnpj) === 1) {
            return false;
        }

        $weights = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        foreach ([12, 13] as $position) {
            $sum = 0;
            $offset = 13 - $position;

            for ($i = 0; $i < $position; $i++) {
                // Valor do caractere = código ASCII - 48 (0-9 => 0-9, A => 17 ... Z => 42).
                $sum += (ord($cnpj[$i]) - 48) * $weights[$i + $offset];
            }

            $remainder = $sum % 11;
            $digit = $remainder < 2 ? 0 : 11 - $remainder;

            if ((int) $cnpj[$position] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public static function isCpfOrCnpj(?string $value): bool
    {
        return self::isCpf($value) || self::isCnpj($value);
    }

    /**
     * 000.000.000-00
     */
    public static function formatCpf(?string $value): string
    {
        $cpf = self::clean($value);

        if (strlen($cpf) !== 11) {
            return (string) $value;
        }

        return substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9, 2);
    }

    /**
     * 00.000.000/0000-00 (ou AA.AAA.AAA/AAAA-00 no formato alfanumérico)
     */
    public static function formatCnpj(?string $value): string
    {
        $cnpj = self::clean($value);

        if (strlen($cnpj) !== 14) {
            return (string) $value;
        }

        return substr($cnpj, 0, 2).'.'.substr($cnpj, 2, 3).'.'.substr($cnpj, 5, 3).'/'.substr($cnpj, 8, 4).'-'.substr($cnpj, 12, 2);
    }

    /**
     * Formata como CPF (11 caracteres) ou CNPJ (14 caracteres). Outros tamanhos voltam sem alteração.
     */
    public static function format(?string $value): string
    {
        return match (strlen(self::clean($value))) {
            11 => self::formatCpf($value),
            14 => self::formatCnpj($value),
            default => (string) $value,
        };
    }
}
