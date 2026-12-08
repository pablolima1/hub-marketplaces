<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Busca de SKUs simples (componentes de kit) enquanto o usuário digita.
 */
final class BuscarSkusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'busca' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }

    public function busca(): string
    {
        return $this->string('busca')->trim()->toString();
    }
}
