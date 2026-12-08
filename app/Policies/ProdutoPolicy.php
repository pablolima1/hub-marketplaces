<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Produto;
use App\Models\User;

/**
 * Uma única empresa: todos os usuários autenticados gerenciam o catálogo.
 * Quando houver perfis (ex.: operador só consulta), as regras entram aqui.
 */
final class ProdutoPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Produto $produto): bool
    {
        return true;
    }

    public function delete(User $user, Produto $produto): bool
    {
        return true;
    }
}
