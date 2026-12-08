<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Cep as CepSupport;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class Cep implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! CepSupport::isValid($value)) {
            $fail('O campo :attribute deve ser um CEP válido.');
        }
    }
}
