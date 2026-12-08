<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Sku;
use Spatie\LaravelData\Data;

/**
 * SKU simples para escolher como componente de kit (busca e lista de componentes). Tipo TS: App.Data.SkuOpcaoData
 *
 * Espera o Sku carregado com `produto`.
 */
final class SkuOpcaoData extends Data
{
    public function __construct(
        public int $id,
        public string $codigo,
        /** Nome do produto + variação, ex.: "Camiseta básica · Azul / M". */
        public string $descricao,
        public int $custo_medio,
        public int $disponivel,
        public bool $ativo,
    ) {}

    public static function fromModel(Sku $sku, int $disponivel): self
    {
        return new self(
            id: $sku->id,
            codigo: $sku->codigo,
            descricao: collect([$sku->produto->nome, $sku->nome_variacao])->filter()->implode(' · '),
            custo_medio: $sku->custo_medio,
            disponivel: $disponivel,
            ativo: $sku->ativo && $sku->produto->ativo,
        );
    }
}
