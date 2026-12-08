<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\ClienteFiltrosData;
use App\Data\ClienteFormData;
use App\Models\Cliente;
use App\Models\User;
use App\Repositories\Contracts\ClienteRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Regras de negócio de clientes.
 *
 * Recebe DTOs ou primitivos (nunca Request) e devolve Models/coleções (nunca respostas HTTP).
 * Não acessa o banco diretamente: queries e persistência ficam no ClienteRepository.
 * Operações que alterarem mais de uma tabela devem ficar dentro de DB::transaction().
 */
final class ClienteService
{
    public function __construct(
        private readonly ClienteRepositoryInterface $clienteRepository,
    ) {}

    /**
     * Lista os clientes do usuário com busca, filtro de status, ordenação e paginação.
     *
     * @return LengthAwarePaginator<int, Cliente>
     */
    public function listar(User $user, ClienteFiltrosData $filtros): LengthAwarePaginator
    {
        return $this->clienteRepository->paginateByUser($user, $filtros, ClienteFiltrosData::POR_PAGINA);
    }

    public function criar(User $user, ClienteFormData $dados): Cliente
    {
        return $this->clienteRepository->createForUser($user, $dados->toModelAttributes());
    }

    public function atualizar(Cliente $cliente, ClienteFormData $dados): Cliente
    {
        return $this->clienteRepository->update($cliente, $dados->toModelAttributes());
    }

    public function excluir(Cliente $cliente): void
    {
        $this->clienteRepository->delete($cliente);
    }
}
