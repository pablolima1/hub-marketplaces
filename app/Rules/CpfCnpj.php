<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Documento;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida um CPF ou CNPJ válido (com ou sem máscara).
 *
 * Uso: 'documento' => ['required', new CpfCnpj]
 */
final class CpfCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Documento::isCpfOrCnpj($value)) {
            $fail('O campo :attribute deve ser um CPF ou CNPJ válido.');
        }
    }
}
