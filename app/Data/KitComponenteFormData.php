<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Componente no formulário de kit. Tipo TS: App.Data.KitComponenteFormData
 */
final class KitComponenteFormData extends Data
{
    public function __construct(
        public int $sku_id,
        public int $quantidade,
    ) {}
}
