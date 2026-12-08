<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\ClienteFiltrosData;
use App\Enums\ClienteOrdenacao;
use App\Enums\ClienteStatus;
use App\Enums\SortDirection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da listagem de clientes (query string).
 */
final class ListClientesRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(ClienteStatus::class)],
            'ordenar' => ['nullable', Rule::enum(ClienteOrdenacao::class)],
            'direcao' => ['nullable', Rule::enum(SortDirection::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): ClienteFiltrosData
    {
        return new ClienteFiltrosData(
            busca: $this->filled('busca') ? $this->string('busca')->trim()->toString() : null,
            status: $this->enum('status', ClienteStatus::class),
            ordenar: $this->enum('ordenar', ClienteOrdenacao::class) ?? ClienteOrdenacao::Nome,
            direcao: $this->enum('direcao', SortDirection::class) ?? SortDirection::Asc,
        );
    }
}
