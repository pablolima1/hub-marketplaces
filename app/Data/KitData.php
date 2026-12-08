<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\KitComponente;
use App\Models\Sku;
use Spatie\LaravelData\Data;

/**
 * Kit na listagem. Tipo TS: App.Data.KitData
 *
 * Espera o Sku (kit) carregado com `produto` e `componentes`.
 */
final class KitData extends Data
{
    public function __construct(
        public int $id,
        public string $codigo,
        public string $nome,
        public bool $ativo,
        /** Ex.: "2× CAM-AZ-M + 1× MEIA-01". */
        public string $composicao,
        /** Soma do custo médio dos componentes (centavos). */
        public int $custo,
        public ?int $preco_referencia,
        /** Quantos kits dá para montar com o estoque dos componentes. */
        public int $disponivel,
        public string $created_at,
    ) {}

    public static function fromModel(Sku $kit, int $disponivel): self
    {
        return new self(
            id: $kit->id,
            codigo: $kit->codigo,
            nome: $kit->produto->nome,
            ativo: $kit->ativo && $kit->produto->ativo,
            composicao: $kit->componentes
                ->map(fn (Sku $componente): string => self::quantidade($componente).'× '.$componente->codigo)
                ->implode(' + '),
            custo: (int) $kit->componentes->sum(
                fn (Sku $componente): int => self::quantidade($componente) * $componente->custo_medio,
            ),
            preco_referencia: $kit->preco_referencia,
            disponivel: $disponivel,
            created_at: $kit->created_at?->toIso8601String() ?? '',
        );
    }

    private static function quantidade(Sku $componente): int
    {
        /** @var KitComponente $pivot */
        $pivot = $componente->getRelation('pivot');

        return $pivot->quantidade;
    }
}
