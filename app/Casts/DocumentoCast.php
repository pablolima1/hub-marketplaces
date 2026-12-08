<?php

declare(strict_types=1);

namespace App\Casts;

use App\Support\Documento;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Armazena CPF/CNPJ sem máscara (somente [0-9A-Z]).
 *
 * Uso no Model: protected function casts(): array { return ['cpf_cnpj' => DocumentoCast::class]; }
 *
 * @implements CastsAttributes<string|null, string|null>
 */
final class DocumentoCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return Documento::clean($value);
    }
}
