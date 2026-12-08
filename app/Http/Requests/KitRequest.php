<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\KitFormData;
use App\Models\Sku;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação de criação e edição de kits. A autorização fica na SkuPolicy.
 */
final class KitRequest extends FormRequest
{
    private const int MAX_UNSIGNED_INT = 4_294_967_295;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza: textos sem espaços nas pontas, GTIN só com dígitos e dimensões com ponto decimal.
     */
    protected function prepareForValidation(): void
    {
        $texto = fn (string $campo): mixed => is_string($valor = $this->input($campo))
            ? (trim($valor) === '' ? null : trim($valor))
            : $valor;

        $this->merge([
            'nome' => $texto('nome'),
            'descricao' => $texto('descricao'),
            'codigo' => $texto('codigo'),
            'gtin' => $this->filled('gtin') ? ((string) preg_replace('/\D/', '', $this->string('gtin')->toString()) ?: null) : null,
            'altura_cm' => $this->decimal('altura_cm'),
            'largura_cm' => $this->decimal('largura_cm'),
            'comprimento_cm' => $this->decimal('comprimento_cm'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $kit = $this->route('kit');

        return [
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'codigo' => ['required', 'string', 'max:60', Rule::unique('skus', 'codigo')->ignore($kit instanceof Sku ? $kit->id : null)],
            'gtin' => ['nullable', 'string', 'regex:/^(\d{8}|\d{12,14})$/'],
            'preco_referencia' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_UNSIGNED_INT],
            'peso_gramas' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_UNSIGNED_INT],
            'altura_cm' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'largura_cm' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'comprimento_cm' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'ativo' => ['required', 'boolean'],
            'componentes' => ['required', 'array', 'min:1', 'max:50'],
            'componentes.*' => ['array'],
            'componentes.*.sku_id' => ['required', 'integer', 'distinct', Rule::exists('skus', 'id')->where('kit', false)],
            'componentes.*.quantidade' => ['required', 'integer', 'min:1', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'codigo' => 'código (SKU)',
            'gtin' => 'GTIN/EAN',
            'preco_referencia' => 'preço de referência',
            'peso_gramas' => 'peso',
            'altura_cm' => 'altura',
            'largura_cm' => 'largura',
            'comprimento_cm' => 'comprimento',
            'componentes' => 'componentes',
            'componentes.*.sku_id' => 'componente',
            'componentes.*.quantidade' => 'quantidade',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.unique' => 'Este código já está em uso em outro produto ou kit.',
            'gtin.regex' => 'O GTIN/EAN deve ter 8, 12, 13 ou 14 dígitos.',
            'componentes.required' => 'Adicione pelo menos um componente.',
            'componentes.min' => 'Adicione pelo menos um componente.',
            'componentes.*.sku_id.distinct' => 'Este componente está repetido.',
            'componentes.*.sku_id.exists' => 'O componente precisa ser um SKU simples (kits não podem compor outros kits).',
        ];
    }

    public function toData(): KitFormData
    {
        return KitFormData::from($this->validated());
    }

    private function decimal(string $campo): mixed
    {
        $valor = $this->input($campo);

        return is_string($valor) ? (str_replace(',', '.', trim($valor)) ?: null) : $valor;
    }
}
