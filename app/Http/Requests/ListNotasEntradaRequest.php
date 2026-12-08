<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\NotaEntradaFiltrosData;
use App\Enums\NotaEntradaSituacao;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da listagem de notas de entrada (query string).
 */
final class ListNotasEntradaRequest extends FormRequest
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
            'busca' => ['nullable', 'string', 'max:100'],
            'situacao' => ['nullable', Rule::enum(NotaEntradaSituacao::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): NotaEntradaFiltrosData
    {
        return new NotaEntradaFiltrosData(
            busca: $this->filled('busca') ? $this->string('busca')->trim()->toString() : null,
            situacao: $this->enum('situacao', NotaEntradaSituacao::class),
        );
    }
}
