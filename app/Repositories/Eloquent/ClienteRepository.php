<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\ClienteFiltrosData;
use App\Models\Cliente;
use App\Models\User;
use App\Repositories\Contracts\ClienteRepositoryInterface;
use App\Support\Documento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Implementação Eloquent do repositório de clientes: concentra queries e persistência.
 * Sem regra de negócio aqui (isso fica no ClienteService).
 */
final class ClienteRepository implements ClienteRepositoryInterface
{
    public function paginateByUser(User $user, ClienteFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        return Cliente::query()
            ->whereBelongsTo($user)
            ->when($filtros->busca, fn (Builder $query, string $busca) => $this->applySearch($query, $busca))
            ->when($filtros->status, fn (Builder $query, $status) => $query->where('status', $status))
            ->orderBy($filtros->ordenar->value, $filtros->direcao->value)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function createForUser(User $user, array $attributes): Cliente
    {
        $cliente = new Cliente($attributes);
        $cliente->user()->associate($user);
        $cliente->save();

        return $cliente;
    }

    public function update(Cliente $cliente, array $attributes): Cliente
    {
        $cliente->update($attributes);

        return $cliente;
    }

    public function delete(Cliente $cliente): void
    {
        $cliente->delete();
    }

    /**
     * Busca por nome, e-mail ou documento/telefone (com ou sem máscara).
     *
     * @param  Builder<Cliente>  $query
     */
    private function applySearch(Builder $query, string $busca): void
    {
        $documento = Documento::clean($busca);

        $query->where(function (Builder $query) use ($busca, $documento): void {
            $query->where('nome', 'like', "%{$busca}%")
                ->orWhere('email', 'like', "%{$busca}%");

            if (strlen($documento) >= 3) {
                $query->orWhere('cpf_cnpj', 'like', "%{$documento}%")
                    ->orWhere('telefone', 'like', "%{$documento}%");
            }
        });
    }
}
