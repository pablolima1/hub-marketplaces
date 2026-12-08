<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\KitFiltrosData;
use App\Enums\KitOrdenacao;
use App\Enums\ProdutoStatus;
use App\Enums\SortDirection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da listagem de kits (query string).
 */
final class ListKitsRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(ProdutoStatus::class)],
            'ordenar' => ['nullable', Rule::enum(KitOrdenacao::class)],
            'direcao' => ['nullable', Rule::enum(SortDirection::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): KitFiltrosData
    {
        return new KitFiltrosData(
            busca: $this->filled('busca') ? $this->string('busca')->trim()->toString() : null,
            status: $this->enum('status', ProdutoStatus::class),
            ordenar: $this->enum('ordenar', KitOrdenacao::class) ?? KitOrdenacao::Nome,
            direcao: $this->enum('direcao', SortDirection::class) ?? SortDirection::Asc,
        );
    }
}
