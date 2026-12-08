<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\User;
use App\Repositories\Contracts\CompraRepositoryInterface;

/**
 * Implementação Eloquent. Sem regra de negócio aqui.
 */
final class CompraRepository implements CompraRepositoryInterface
{
    public function create(array $attributes, ?User $user): Compra
    {
        $compra = new Compra($attributes);
        $compra->user()->associate($user);
        $compra->save();

        return $compra;
    }

    public function createItem(Compra $compra, array $attributes): CompraItem
    {
        return $compra->itens()->create($attributes);
    }
}
