<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;

/**
 * Exemplo de autorização por "dono do registro": cada usuário só acessa os próprios clientes.
 * Para sistemas em que todos os usuários compartilham os dados, troque as regras
 * (ex.: por perfil/papel do usuário) e remova o filtro whereBelongsTo do ClienteService.
 */
final class ClientePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Cliente $cliente): bool
    {
        return $cliente->user_id === $user->id;
    }

    public function delete(User $user, Cliente $cliente): bool
    {
        return $cliente->user_id === $user->id;
    }
}
