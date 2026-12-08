<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Telefone as TelefoneSupport;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida telefone brasileiro com DDD: celular (11 dígitos) ou fixo (10 dígitos), com ou sem máscara.
 */
final class Telefone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! TelefoneSupport::isValid($value)) {
            $fail('O campo :attribute deve ser um telefone válido com DDD.');
        }
    }
}
