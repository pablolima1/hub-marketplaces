<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Produto;
use App\Models\Sku;
use App\Repositories\Eloquent\SkuRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;

/**
 * Acesso a dados de SKUs. Os Services dependem desta interface, nunca da implementação.
 */
#[Bind(SkuRepository::class)]
interface SkuRepositoryInterface
{
    /**
     * Recarrega o SKU com lock de escrita (usar dentro de transação).
     */
    public function lockForUpdate(Sku $sku): Sku;

    /**
     * Componentes do kit, ordenados por id, com a quantidade em `pivot->quantidade`.
     *
     * @return Collection<int, Sku>
     */
    public function componentsOf(Sku $kit): Collection;

    /**
     * SKUs simples (sem kits) do produto, indexados pelo id.
     *
     * @return Collection<int, Sku>
     */
    public function simpleSkusOf(Produto $produto): Collection;

    /**
     * Dos SKUs informados, os que têm movimentação de estoque ou fazem parte de algum kit
     * (e por isso não podem ser removidos).
     *
     * @param  list<int>  $ids
     * @return Collection<int, Sku>
     */
    public function findInUse(array $ids): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createForProduto(Produto $produto, array $attributes): Sku;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Sku $sku, array $attributes): Sku;

    /**
     * @param  int  $custoMedio  Centavos
     */
    public function updateCustoMedio(Sku $sku, int $custoMedio): Sku;

    /**
     * @param  list<int>  $ids
     */
    public function deleteMany(array $ids): void;
}
