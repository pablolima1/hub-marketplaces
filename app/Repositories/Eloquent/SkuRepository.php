<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\KitFiltrosData;
use App\Enums\KitOrdenacao;
use App\Enums\ProdutoStatus;
use App\Models\Produto;
use App\Models\Sku;
use App\Repositories\Contracts\SkuRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Pagination\LengthAwarePaginator;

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

    public function paginateKits(KitFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        $ordenacao = $filtros->ordenar === KitOrdenacao::Nome
            ? Produto::query()->select('nome')->whereColumn('produtos.id', 'skus.produto_id')
            : "skus.{$filtros->ordenar->value}";

        return Sku::query()
            ->where('kit', true)
            ->with(['produto', 'componentes' => fn (BelongsToMany $query) => $query->orderBy('skus.id')])
            ->when($filtros->busca, fn (Builder $query, string $busca) => $query->where(
                fn (Builder $query) => $query
                    ->where('codigo', 'like', "%{$busca}%")
                    ->orWhereHas('produto', fn (Builder $produto) => $produto->where('nome', 'like', "%{$busca}%"))
                    ->orWhereHas('componentes', fn (Builder $componente) => $componente->where('codigo', 'like', "%{$busca}%")),
            ))
            ->when($filtros->status, fn (Builder $query, ProdutoStatus $status) => $query->where('ativo', $status->isAtivo()))
            ->orderBy($ordenacao, $filtros->direcao->value)
            ->orderBy('skus.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function loadKit(Sku $kit): Sku
    {
        return $kit->load(['produto', 'componentes' => fn (BelongsToMany $query) => $query->with('produto')->orderBy('skus.id')]);
    }

    public function searchSimple(string $busca, int $limit): Collection
    {
        return Sku::query()
            ->where('kit', false)
            ->where(fn (Builder $query) => $query
                ->where('codigo', 'like', "%{$busca}%")
                ->orWhere('gtin', 'like', "%{$busca}%")
                ->orWhere('nome_variacao', 'like', "%{$busca}%")
                ->orWhereHas('produto', fn (Builder $produto) => $produto->where('nome', 'like', "%{$busca}%")))
            ->with('produto')
            ->orderByDesc('ativo')
            ->orderBy('codigo')
            ->limit($limit)
            ->get();
    }

    public function syncComponentes(Sku $kit, array $componentes): void
    {
        $kit->componentes()->sync($componentes);
    }

    public function countOf(Produto $produto): int
    {
        return $produto->skus()->count();
    }

    public function findSimpleWithProduto(array $ids): Collection
    {
        return Sku::query()->whereKey($ids)->where('kit', false)->with('produto')->get()->keyBy('id');
    }

    public function findSimpleByGtins(array $gtins): Collection
    {
        if ($gtins === []) {
            return new Collection;
        }

        return Sku::query()->whereIn('gtin', $gtins)->where('kit', false)->with('produto')->orderBy('id')->get();
    }
}
