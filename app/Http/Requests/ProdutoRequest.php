<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\ProdutoFormData;
use App\Models\Produto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Validação de criação e edição de produtos com seus SKUs simples. A autorização fica na ProdutoPolicy.
 */
final class ProdutoRequest extends FormRequest
{
    private const int MAX_UNSIGNED_INT = 4_294_967_295;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza os SKUs: código sem espaços nas pontas, GTIN só com dígitos e dimensões com ponto decimal.
     */
    protected function prepareForValidation(): void
    {
        $skus = $this->input('skus');

        if (! is_array($skus)) {
            return;
        }

        $texto = fn (mixed $valor): mixed => is_string($valor) ? (trim($valor) === '' ? null : trim($valor)) : $valor;

        $this->merge([
            'nome' => $texto($this->input('nome')),
            'marca' => $texto($this->input('marca')),
            'descricao' => $texto($this->input('descricao')),
            'skus' => array_map(function (mixed $sku) use ($texto): mixed {
                if (! is_array($sku)) {
                    return $sku;
                }

                foreach (['codigo', 'nome_variacao'] as $campo) {
                    $sku[$campo] = $texto($sku[$campo] ?? null);
                }

                if (is_string($sku['gtin'] ?? null)) {
                    $sku['gtin'] = (string) preg_replace('/\D/', '', $sku['gtin']) ?: null;
                }

                foreach (['altura_cm', 'largura_cm', 'comprimento_cm'] as $campo) {
                    if (is_string($sku[$campo] ?? null)) {
                        $sku[$campo] = str_replace(',', '.', trim($sku[$campo])) ?: null;
                    }
                }

                return $sku;
            }, $skus),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $produto = $this->route('produto');
        $produtoId = $produto instanceof Produto ? $produto->id : null;

        return [
            'nome' => ['required', 'string', 'max:255'],
            'marca' => ['nullable', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'ativo' => ['required', 'boolean'],
            'skus' => ['required', 'array', 'min:1', 'max:100'],
            'skus.*' => ['array'],
            'skus.*.id' => $produtoId === null
                ? ['prohibited']
                : ['nullable', 'integer', 'distinct', Rule::exists('skus', 'id')->where('produto_id', $produtoId)->where('kit', false)],
            'skus.*.codigo' => ['required', 'string', 'max:60', 'distinct:ignore_case', $this->codigoUnico($produtoId)],
            'skus.*.nome_variacao' => ['nullable', 'string', 'max:255'],
            'skus.*.gtin' => ['nullable', 'string', 'regex:/^(\d{8}|\d{12,14})$/'],
            'skus.*.preco_referencia' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_UNSIGNED_INT],
            'skus.*.estoque_minimo' => ['required', 'integer', 'min:0', 'max:'.self::MAX_UNSIGNED_INT],
            'skus.*.peso_gramas' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_UNSIGNED_INT],
            'skus.*.altura_cm' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'skus.*.largura_cm' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'skus.*.comprimento_cm' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'skus.*.ativo' => ['required', 'boolean'],
        ];

    }

    /**
     * O código é único entre todos os SKUs. Na edição, os SKUs simples do próprio produto ficam de fora:
     * repetições dentro do formulário já são barradas pelo `distinct`, e um código de SKU removido
     * pode ser reaproveitado na mesma edição.
     */
    private function codigoUnico(?int $produtoId): Unique
    {
        $rule = Rule::unique('skus', 'codigo');

        return $produtoId === null
            ? $rule
            : $rule->where(fn (Builder $query) => $query->where('produto_id', '!=', $produtoId)->orWhere('kit', true));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'skus' => 'variações',
            'skus.*.id' => 'variação',
            'skus.*.codigo' => 'código (SKU)',
            'skus.*.nome_variacao' => 'variação',
            'skus.*.gtin' => 'GTIN/EAN',
            'skus.*.preco_referencia' => 'preço de referência',
            'skus.*.estoque_minimo' => 'estoque mínimo',
            'skus.*.peso_gramas' => 'peso',
            'skus.*.altura_cm' => 'altura',
            'skus.*.largura_cm' => 'largura',
            'skus.*.comprimento_cm' => 'comprimento',
            'skus.*.ativo' => 'ativo',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'skus.required' => 'Cadastre pelo menos uma variação.',
            'skus.min' => 'Cadastre pelo menos uma variação.',
            'skus.*.codigo.distinct' => 'Este código está repetido no formulário.',
            'skus.*.codigo.unique' => 'Este código já está em uso em outro produto.',
            'skus.*.gtin.regex' => 'O GTIN/EAN deve ter 8, 12, 13 ou 14 dígitos.',
        ];
    }

    public function toData(): ProdutoFormData
    {
        return ProdutoFormData::from($this->validated());
    }
}
