<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\ProdutoFiltrosData;
use App\Data\ProdutoFormData;
use App\Data\SkuFormData;
use App\Models\Produto;
use App\Models\Sku;
use App\Repositories\Contracts\ProdutoRepositoryInterface;
use App\Repositories\Contracts\SkuRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cadastro de produtos e das variações (SKUs simples). Kits são cadastrados à parte.
 *
 * SKUs com movimentação de estoque ou que fazem parte de um kit não podem ser removidos
 * (nem o produto excluído): o caminho é inativar.
 */
final class ProdutoService
{
    public function __construct(
        private readonly ProdutoRepositoryInterface $produtoRepository,
        private readonly SkuRepositoryInterface $skuRepository,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Produto>
     */
    public function listar(ProdutoFiltrosData $filtros): LengthAwarePaginator
    {
        return $this->produtoRepository->paginate($filtros, ProdutoFiltrosData::POR_PAGINA);
    }

    public function carregarParaEdicao(Produto $produto): Produto
    {
        return $this->produtoRepository->loadForEdit($produto);
    }

    public function criar(ProdutoFormData $dados): Produto
    {
        return DB::transaction(function () use ($dados): Produto {
            $produto = $this->produtoRepository->create($dados->toModelAttributes());

            foreach ($dados->skus as $sku) {
                $this->skuRepository->createForProduto($produto, $sku->toModelAttributes());
            }

            return $produto;
        });
    }

    /**
     * Atualiza o produto e sincroniza os SKUs simples: altera os que vieram com id, cria os novos
     * e remove os que saíram da lista. Os kits do produto não são tocados.
     *
     * @throws ValidationException quando um SKU removido já está em uso
     */
    public function atualizar(Produto $produto, ProdutoFormData $dados): Produto
    {
        return DB::transaction(function () use ($produto, $dados): Produto {
            $this->produtoRepository->update($produto, $dados->toModelAttributes());

            $existentes = $this->skuRepository->simpleSkusOf($produto);
            $mantidos = array_filter(array_map(fn (SkuFormData $sku): ?int => $sku->id, $dados->skus));
            $removidos = array_values(array_diff($existentes->modelKeys(), $mantidos));

            if ($removidos !== []) {
                $this->garantirQueNaoEstaoEmUso($removidos, 'skus', 'O SKU :codigos já tem movimentação de estoque ou faz parte de um kit e não pode ser removido. Inative-o.');
                // Remove antes de criar, para um código removido poder ser reaproveitado na mesma edição.
                $this->skuRepository->deleteMany($removidos);
            }

            // Altera os existentes antes de criar os novos, para um código trocado poder ser reaproveitado.
            $novos = [];

            foreach ($dados->skus as $sku) {
                $existente = $sku->id !== null ? $existentes->get($sku->id) : null;

                if ($existente instanceof Sku) {
                    $this->skuRepository->update($existente, $sku->toModelAttributes());
                } else {
                    $novos[] = $sku;
                }
            }

            foreach ($novos as $sku) {
                $this->skuRepository->createForProduto($produto, $sku->toModelAttributes());
            }

            return $produto;
        });
    }

    /**
     * @throws ValidationException quando algum SKU do produto já está em uso
     */
    public function excluir(Produto $produto): void
    {
        $ids = array_values(array_map('intval', $this->skuRepository->simpleSkusOf($produto)->modelKeys()));

        $this->garantirQueNaoEstaoEmUso($ids, 'produto', 'O produto tem SKU com movimentação de estoque ou em kit (:codigos) e não pode ser excluído. Inative-o.');

        $this->produtoRepository->delete($produto);
    }

    /**
     * @param  list<int>  $ids
     *
     * @throws ValidationException
     */
    private function garantirQueNaoEstaoEmUso(array $ids, string $campo, string $mensagem): void
    {
        $emUso = $this->skuRepository->findInUse($ids);

        if ($emUso->isNotEmpty()) {
            throw ValidationException::withMessages([
                $campo => str_replace(':codigos', $emUso->pluck('codigo')->implode(', '), $mensagem),
            ]);
        }
    }
}
