<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Componente de um kit na edição: o SKU e quantas unidades dele vão em 1 kit. Tipo TS: App.Data.KitComponenteData
 */
final class KitComponenteData extends Data
{
    public function __construct(
        public SkuOpcaoData $sku,
        public int $quantidade,
    ) {}
}
