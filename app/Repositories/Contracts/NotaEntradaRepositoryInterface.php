<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\NotaEntradaFiltrosData;
use App\Models\NotaEntrada;
use App\Repositories\Eloquent\NotaEntradaRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Acesso a dados das NF-e de entrada.
 */
#[Bind(NotaEntradaRepository::class)]
interface NotaEntradaRepositoryInterface
{
    /**
     * Mais recentes primeiro; busca por emitente (nome ou CNPJ), número ou chave.
     *
     * @return LengthAwarePaginator<int, NotaEntrada>
     */
    public function paginate(NotaEntradaFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    public function findByChave(string $chave): ?NotaEntrada;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): NotaEntrada;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(NotaEntrada $nota, array $attributes): NotaEntrada;

    /**
     * Resumos que ainda não tiveram a Ciência da Operação registrada (mais antigos primeiro).
     *
     * @return Collection<int, NotaEntrada>
     */
    public function resumosSemCiencia(int $limit): Collection;

    /**
     * Recarrega a nota com lock de escrita (usar dentro de transação).
     */
    public function lockForUpdate(NotaEntrada $nota): NotaEntrada;
}
