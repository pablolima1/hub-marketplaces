<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\ProdutoFiltrosData;
use App\Enums\ProdutoStatus;
use App\Models\Produto;
use App\Repositories\Contracts\ProdutoRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Implementação Eloquent do repositório de produtos. Sem regra de negócio aqui (isso fica no ProdutoService).
 */
final class ProdutoRepository implements ProdutoRepositoryInterface
{
    public function paginate(ProdutoFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        return Produto::query()
            // Kits são produtos com um SKU-kit e têm tela própria: aqui ficam só os produtos com SKU simples.
            ->where(fn (Builder $query) => $query
                ->whereHas('skus', fn (Builder $skus) => $skus->where('kit', false))
                ->orDoesntHave('skus'))
            ->withCount(['skus' => fn (Builder $query) => $query->where('kit', false)])
            ->withSum('estoques as estoque_total', 'quantidade_fisica')
            ->with(['skus' => fn (HasMany $query) => $query->where('kit', false)->select(['id', 'produto_id', 'codigo'])->orderBy('id')])
            ->when($filtros->busca, fn (Builder $query, string $busca) => $this->applySearch($query, $busca))
            ->when($filtros->status, fn (Builder $query, ProdutoStatus $status) => $query->where('ativo', $status->isAtivo()))
            ->orderBy($filtros->ordenar->value, $filtros->direcao->value)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function loadForEdit(Produto $produto): Produto
    {
        return $produto->load(['skus' => fn (HasMany $query) => $query
            ->where('kit', false)
            ->withSum('estoques as estoque_total', 'quantidade_fisica')
            ->withExists('movimentacoes')
            ->orderBy('id'),
        ]);
    }

    public function create(array $attributes): Produto
    {
        return Produto::query()->create($attributes);
    }

    public function update(Produto $produto, array $attributes): Produto
    {
        $produto->update($attributes);

        return $produto;
    }

    public function delete(Produto $produto): void
    {
        $produto->delete();
    }

    /**
     * Busca por nome ou marca do produto, ou por código/GTIN de algum SKU.
     *
     * @param  Builder<Produto>  $query
     */
    private function applySearch(Builder $query, string $busca): void
    {
        $query->where(function (Builder $query) use ($busca): void {
            $query->where('nome', 'like', "%{$busca}%")
                ->orWhere('marca', 'like', "%{$busca}%")
                ->orWhereHas('skus', fn (Builder $skus) => $skus
                    ->where('codigo', 'like', "%{$busca}%")
                    ->orWhere('gtin', 'like', "%{$busca}%"));
        });
    }
}
