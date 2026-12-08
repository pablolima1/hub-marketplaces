<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\KitOrdenacao;
use App\Enums\ProdutoStatus;
use App\Enums\SortDirection;
use Spatie\LaravelData\Data;

/**
 * Filtros da listagem de kits (query string). Tipo TS: App.Data.KitFiltrosData
 */
final class KitFiltrosData extends Data
{
    public const int POR_PAGINA = 15;

    public function __construct(
        public ?string $busca = null,
        public ?ProdutoStatus $status = null,
        public KitOrdenacao $ordenar = KitOrdenacao::Nome,
        public SortDirection $direcao = SortDirection::Asc,
    ) {}
}
