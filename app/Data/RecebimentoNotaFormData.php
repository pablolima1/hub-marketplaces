<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * Recebimento de uma NF-e: como cada item vira estoque. Quantidades e custos vêm do XML (no servidor),
 * não do formulário. Tipo TS: App.Data.RecebimentoNotaFormData
 */
final class RecebimentoNotaFormData extends Data
{
    /**
     * @param  list<RecebimentoItemFormData>  $itens
     */
    public function __construct(
        #[DataCollectionOf(RecebimentoItemFormData::class)]
        public array $itens,
    ) {}
}
