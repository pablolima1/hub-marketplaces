<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\RecebimentoNotaFormData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Decisão de cada item da nota no recebimento. Quantidades e custos não vêm daqui: são lidos do XML.
 */
final class ReceberNotaEntradaRequest extends FormRequest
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
            'itens' => ['required', 'array', 'min:1', 'max:990'],
            'itens.*' => ['array'],
            'itens.*.numero' => ['required', 'integer', 'min:1', 'distinct'],
            'itens.*.ignorar' => ['required', 'boolean'],
            'itens.*.sku_id' => ['nullable', 'required_if:itens.*.ignorar,false', 'integer', Rule::exists('skus', 'id')->where('kit', false)],
            'itens.*.fator' => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'itens.*.sku_id.required_if' => 'Escolha um SKU para este item ou marque para ignorar.',
            'itens.*.sku_id.exists' => 'Escolha um SKU simples (kits não recebem entrada).',
            'itens.*.fator.min' => 'O fator precisa ser pelo menos 1.',
        ];
    }

    public function toData(): RecebimentoNotaFormData
    {
        return RecebimentoNotaFormData::from($this->validated());
    }
}
