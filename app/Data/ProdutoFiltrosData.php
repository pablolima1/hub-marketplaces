<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ProdutoOrdenacao;
use App\Enums\ProdutoStatus;
use App\Enums\SortDirection;
use Spatie\LaravelData\Data;

/**
 * Filtros da listagem de produtos (query string). Tipo TS: App.Data.ProdutoFiltrosData
 */
final class ProdutoFiltrosData extends Data
{
    public const int POR_PAGINA = 15;

    public function __construct(
        public ?string $busca = null,
        public ?ProdutoStatus $status = null,
        public ProdutoOrdenacao $ordenar = ProdutoOrdenacao::Nome,
        public SortDirection $direcao = SortDirection::Asc,
    ) {}
}
