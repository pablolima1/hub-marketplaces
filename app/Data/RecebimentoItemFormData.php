<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Decisão do usuário para um item da nota. Tipo TS: App.Data.RecebimentoItemFormData
 *
 * `ignorar` = o item não entra no estoque (ex.: brinde, material de uso próprio).
 */
final class RecebimentoItemFormData extends Data
{
    public function __construct(
        public int $numero,
        public ?int $sku_id,
        public int $fator,
        public bool $ignorar,
    ) {}
}
