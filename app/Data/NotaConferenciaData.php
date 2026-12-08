<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * Tela de conferência de uma NF-e de entrada. Tipo TS: App.Data.NotaConferenciaData
 */
final class NotaConferenciaData extends Data
{
    /**
     * @param  list<NotaItemConferenciaData>  $itens
     */
    public function __construct(
        public NotaEntradaData $nota,
        #[DataCollectionOf(NotaItemConferenciaData::class)]
        public array $itens,
    ) {}
}
