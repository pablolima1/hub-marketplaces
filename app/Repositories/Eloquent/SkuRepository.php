<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Produto;
use App\Models\Sku;
use App\Repositories\Contracts\SkuRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Implementação Eloquent do repositório de SKUs. Sem regra de negócio aqui.
 */
final class SkuRepository implements SkuRepositoryInterface
{
    public function lockForUpdate(Sku $sku): Sku
    {
        return Sku::query()->lockForUpdate()->findOrFail($sku->id);
    }

    public function componentsOf(Sku $kit): Collection
    {
        return $kit->componentes()->orderBy('skus.id')->get();
    }

    public function simpleSkusOf(Produto $produto): Collection
    {
        return $produto->skus()->where('kit', false)->orderBy('id')->get()->keyBy('id');
    }

    public function findInUse(array $ids): Collection
    {
        return Sku::query()
            ->whereKey($ids)
            ->where(fn (Builder $query) => $query->has('movimentacoes')->orHas('kits'))
            ->orderBy('id')
            ->get();
    }

    public function createForProduto(Produto $produto, array $attributes): Sku
    {
        return $produto->skus()->create($attributes);
    }

    public function update(Sku $sku, array $attributes): Sku
    {
        $sku->update($attributes);

        return $sku;
    }

    public function updateCustoMedio(Sku $sku, int $custoMedio): Sku
    {
        return $this->update($sku, ['custo_medio' => $custoMedio]);
    }

    public function deleteMany(array $ids): void
    {
        Sku::query()->whereKey($ids)->delete();
    }
}
