<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Sku;
use Spatie\LaravelData\Data;

/**
 * SKU (variação) na edição do produto. Valores em centavos e sem máscara. Tipo TS: App.Data.SkuData
 *
 * Espera o Sku carregado com `estoque_total` (ver ProdutoRepository::loadForEdit()).
 */
final class SkuData extends Data
{
    public function __construct(
        public int $id,
        public string $codigo,
        public ?string $nome_variacao,
        public ?string $gtin,
        public ?int $preco_referencia,
        public int $custo_medio,
        public int $estoque_minimo,
        public int $estoque_total,
        public ?int $peso_gramas,
        public ?string $altura_cm,
        public ?string $largura_cm,
        public ?string $comprimento_cm,
        public bool $ativo,
        /** Já tem movimentação de estoque (não pode ser removido). */
        public bool $tem_movimentacoes,
    ) {}

    public static function fromModel(Sku $sku): self
    {
        return new self(
            id: $sku->id,
            codigo: $sku->codigo,
            nome_variacao: $sku->nome_variacao,
            gtin: $sku->gtin,
            preco_referencia: $sku->preco_referencia,
            custo_medio: $sku->custo_medio,
            estoque_minimo: $sku->estoque_minimo,
            estoque_total: self::aggregate($sku->getAttribute('estoque_total')),
            peso_gramas: $sku->peso_gramas,
            altura_cm: $sku->altura_cm,
            largura_cm: $sku->largura_cm,
            comprimento_cm: $sku->comprimento_cm,
            ativo: $sku->ativo,
            tem_movimentacoes: (bool) $sku->getAttribute('movimentacoes_exists'),
        );
    }

    /**
     * Agregado carregado pela query (withCount/withSum); vem como string ou null do banco.
     */
    private static function aggregate(mixed $valor): int
    {
        return is_numeric($valor) ? (int) $valor : 0;
    }
}
