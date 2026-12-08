<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\User;
use App\Repositories\Eloquent\CompraRepository;
use Illuminate\Container\Attributes\Bind;

/**
 * Persistência de compras e itens.
 */
#[Bind(CompraRepository::class)]
interface CompraRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, ?User $user): Compra;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createItem(Compra $compra, array $attributes): CompraItem;
}
