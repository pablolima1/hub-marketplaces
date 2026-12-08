<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\KitFiltrosData;
use App\Models\Produto;
use App\Models\Sku;
use App\Repositories\Eloquent\SkuRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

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

    /**
     * Kits com busca (nome, código do kit ou de um componente), filtro de status, ordenação e paginação.
     * Cada kit vem com `produto` e `componentes` (ordenados por id).
     *
     * @return LengthAwarePaginator<int, Sku>
     */
    public function paginateKits(KitFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    /**
     * Carrega `produto` e `componentes.produto` do kit.
     */
    public function loadKit(Sku $kit): Sku;

    /**
     * SKUs simples (sem kits) por código, GTIN ou nome do produto, com `produto` carregado.
     * Ativos primeiro, depois por código.
     *
     * @return Collection<int, Sku>
     */
    public function searchSimple(string $busca, int $limit): Collection;

    /**
     * Substitui os componentes do kit.
     *
     * @param  array<int, array{quantidade: int}>  $componentes  sku_id => ['quantidade' => n]
     */
    public function syncComponentes(Sku $kit, array $componentes): void;

    /**
     * Quantidade de SKUs (simples e kits) do produto.
     */
    public function countOf(Produto $produto): int;

    /**
     * SKUs simples (sem kits) pelos ids, indexados pelo id, com `produto` carregado.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Sku>
     */
    public function findSimpleWithProduto(array $ids): Collection;

    /**
     * SKUs simples com estes GTINs, com `produto` carregado (o primeiro de cada GTIN vence).
     *
     * @param  list<string>  $gtins
     * @return Collection<int, Sku>
     */
    public function findSimpleByGtins(array $gtins): Collection;
}
