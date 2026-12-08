<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Dados de entrada de um SKU dentro do formulário de produto. Tipo TS: App.Data.SkuFormData
 *
 * `id` nulo = SKU novo. Dimensões em cm com ponto decimal ("12.50").
 */
final class SkuFormData extends Data
{
    public function __construct(
        public ?int $id,
        public string $codigo,
        public ?string $nome_variacao,
        public ?string $gtin,
        public ?int $preco_referencia,
        public int $estoque_minimo,
        public ?int $peso_gramas,
        public ?string $altura_cm,
        public ?string $largura_cm,
        public ?string $comprimento_cm,
        public bool $ativo,
    ) {}

    /**
     * Atributos para preencher o Model.
     *
     * @return array<string, mixed>
     */
    public function toModelAttributes(): array
    {
        return [
            'codigo' => $this->codigo,
            'nome_variacao' => $this->nome_variacao,
            'gtin' => $this->gtin,
            'preco_referencia' => $this->preco_referencia,
            'estoque_minimo' => $this->estoque_minimo,
            'peso_gramas' => $this->peso_gramas,
            'altura_cm' => $this->altura_cm,
            'largura_cm' => $this->largura_cm,
            'comprimento_cm' => $this->comprimento_cm,
            'ativo' => $this->ativo,
        ];
    }
}
