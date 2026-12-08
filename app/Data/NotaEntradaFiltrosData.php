<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\NotaEntradaSituacao;
use Spatie\LaravelData\Data;

/**
 * Filtros da listagem de notas de entrada (query string). Tipo TS: App.Data.NotaEntradaFiltrosData
 */
final class NotaEntradaFiltrosData extends Data
{
    public const int POR_PAGINA = 20;

    public function __construct(
        public ?string $busca = null,
        public ?NotaEntradaSituacao $situacao = null,
    ) {}
}
