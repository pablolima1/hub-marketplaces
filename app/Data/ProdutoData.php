<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Produto;
use Spatie\LaravelData\Data;

/**
 * Produto na listagem. Tipo TS: App.Data.ProdutoData
 *
 * Espera o Produto carregado com `skus_count` e `estoque_total` (ver ProdutoRepository::paginate()).
 */
final class ProdutoData extends Data
{
    public function __construct(
        public int $id,
        public string $nome,
        public ?string $marca,
        public bool $ativo,
        public int $skus_count,
        public int $estoque_total,
        /** Códigos dos SKUs (até 3), para identificar o produto na lista. */
        public string $codigos,
        public string $created_at,
    ) {}

    public static function fromModel(Produto $produto): self
    {
        return new self(
            id: $produto->id,
            nome: $produto->nome,
            marca: $produto->marca,
            ativo: $produto->ativo,
            skus_count: self::aggregate($produto->getAttribute('skus_count')),
            estoque_total: self::aggregate($produto->getAttribute('estoque_total')),
            codigos: $produto->skus->take(3)->pluck('codigo')->implode(', '),
            created_at: $produto->created_at?->toIso8601String() ?? '',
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
