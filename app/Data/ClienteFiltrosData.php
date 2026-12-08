<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ClienteOrdenacao;
use App\Enums\ClienteStatus;
use App\Enums\SortDirection;
use Spatie\LaravelData\Data;

/**
 * Filtros da listagem de clientes (query string). Tipo TS: App.Data.ClienteFiltrosData
 */
final class ClienteFiltrosData extends Data
{
    public const int POR_PAGINA = 15;

    public function __construct(
        public ?string $busca = null,
        public ?ClienteStatus $status = null,
        public ClienteOrdenacao $ordenar = ClienteOrdenacao::Nome,
        public SortDirection $direcao = SortDirection::Asc,
    ) {}
}
