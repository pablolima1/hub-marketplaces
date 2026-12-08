<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\ProdutoFiltrosData;
use App\Models\Produto;
use App\Repositories\Eloquent\ProdutoRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Acesso a dados de produtos. Os Services dependem desta interface, nunca da implementação.
 */
#[Bind(ProdutoRepository::class)]
interface ProdutoRepositoryInterface
{
    /**
     * Produtos com busca (nome, marca, código ou GTIN dos SKUs), filtro de status, ordenação e paginação.
     * Produtos que só têm kits ficam de fora (kits têm tela própria).
     * Cada produto vem com `skus_count` e os SKUs simples (só id e código), e `estoque_total`.
     *
     * @return LengthAwarePaginator<int, Produto>
     */
    public function paginate(ProdutoFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    /**
     * Carrega os SKUs simples (sem kits) com `estoque_total` e `movimentacoes_exists`.
     */
    public function loadForEdit(Produto $produto): Produto;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Produto;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Produto $produto, array $attributes): Produto;

    public function delete(Produto $produto): void;
}
