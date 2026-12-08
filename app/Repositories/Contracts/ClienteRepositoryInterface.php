<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\ClienteFiltrosData;
use App\Models\Cliente;
use App\Models\User;
use App\Repositories\Eloquent\ClienteRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Acesso a dados de clientes. Os Services dependem desta interface, nunca da implementação.
 *
 * O binding para a implementação Eloquent é feito pelo atributo #[Bind] (sem ServiceProvider).
 */
#[Bind(ClienteRepository::class)]
interface ClienteRepositoryInterface
{
    /**
     * Clientes do usuário com busca, filtro de status, ordenação e paginação.
     *
     * @return LengthAwarePaginator<int, Cliente>
     */
    public function paginateByUser(User $user, ClienteFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createForUser(User $user, array $attributes): Cliente;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Cliente $cliente, array $attributes): Cliente;

    public function delete(Cliente $cliente): void;
}
