<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Item da NF-e na conferência, com o SKU sugerido (pela memória do fornecedor ou pelo GTIN).
 * Tipo TS: App.Data.NotaItemConferenciaData
 */
final class NotaItemConferenciaData extends Data
{
    public function __construct(
        public int $numero,
        public string $codigo,
        public string $descricao,
        public ?string $gtin,
        public string $unidade,
        /** Quantidade na unidade da nota, como veio no XML (ex.: "2.0000"). */
        public string $quantidade,
        /** Quanto o item custou no total (centavos), já com frete, IPI e ST rateados. */
        public int $custo_total,
        public ?SkuOpcaoData $sku,
        public int $fator,
        /** De onde veio a sugestão de SKU: "memoria" (já ligado antes) ou "gtin". */
        public ?string $sugestao,
    ) {}
}
