<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\KitComponenteData;
use App\Data\KitData;
use App\Data\KitDetalheData;
use App\Data\KitFiltrosData;
use App\Data\KitFormData;
use App\Data\SkuOpcaoData;
use App\Models\KitComponente;
use App\Models\Sku;
use App\Repositories\Contracts\ProdutoRepositoryInterface;
use App\Repositories\Contracts\SkuRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Cadastro de kits. Um kit é um produto com um único SKU marcado como kit, sem estoque próprio:
 * o estoque e o custo vêm dos componentes (SKUs simples).
 */
final class KitService
{
    private const int LIMITE_BUSCA = 20;

    public function __construct(
        private readonly SkuRepositoryInterface $skuRepository,
        private readonly ProdutoRepositoryInterface $produtoRepository,
        private readonly EstoqueService $estoqueService,
    ) {}

    /**
     * @return LengthAwarePaginator<int, KitData>
     */
    public function listar(KitFiltrosData $filtros): LengthAwarePaginator
    {
        $kits = $this->skuRepository->paginateKits($filtros, KitFiltrosData::POR_PAGINA);
        $disponivel = $this->estoqueService->disponivelDosKits($kits->getCollection());

        return $kits->through(fn (Sku $kit): KitData => KitData::fromModel($kit, $disponivel[$kit->id] ?? 0));
    }

    public function detalhar(Sku $kit): KitDetalheData
    {
        $kit = $this->skuRepository->loadKit($kit);
        $disponivel = $this->estoqueService->disponivelPorSku(
            array_values($kit->componentes->map(fn (Sku $componente): int => $componente->id)->all()),
        );

        return new KitDetalheData(
            id: $kit->id,
            nome: $kit->produto->nome,
            descricao: $kit->produto->descricao,
            codigo: $kit->codigo,
            gtin: $kit->gtin,
            preco_referencia: $kit->preco_referencia,
            peso_gramas: $kit->peso_gramas,
            altura_cm: $kit->altura_cm,
            largura_cm: $kit->largura_cm,
            comprimento_cm: $kit->comprimento_cm,
            ativo: $kit->ativo && $kit->produto->ativo,
            componentes: array_values($kit->componentes->map(function (Sku $componente) use ($disponivel): KitComponenteData {
                /** @var KitComponente $pivot */
                $pivot = $componente->getRelation('pivot');

                return new KitComponenteData(
                    sku: SkuOpcaoData::fromModel($componente, $disponivel[$componente->id] ?? 0),
                    quantidade: $pivot->quantidade,
                );
            })->all()),
        );
    }

    /**
     * SKUs simples que podem ser componentes de kit, para a busca do formulário.
     *
     * @return list<SkuOpcaoData>
     */
    public function buscarComponentes(string $busca): array
    {
        $skus = $this->skuRepository->searchSimple($busca, self::LIMITE_BUSCA);
        $disponivel = $this->estoqueService->disponivelPorSku(
            array_values($skus->map(fn (Sku $sku): int => $sku->id)->all()),
        );

        return array_values($skus->map(
            fn (Sku $sku): SkuOpcaoData => SkuOpcaoData::fromModel($sku, $disponivel[$sku->id] ?? 0),
        )->all());
    }

    public function criar(KitFormData $dados): Sku
    {
        return DB::transaction(function () use ($dados): Sku {
            $produto = $this->produtoRepository->create($dados->toProdutoAttributes());
            $kit = $this->skuRepository->createForProduto($produto, $dados->toSkuAttributes());
            $this->skuRepository->syncComponentes($kit, $dados->componentesParaSync());

            return $kit;
        });
    }

    public function atualizar(Sku $kit, KitFormData $dados): Sku
    {
        return DB::transaction(function () use ($kit, $dados): Sku {
            $this->produtoRepository->update($kit->produto, $dados->toProdutoAttributes());
            $this->skuRepository->update($kit, $dados->toSkuAttributes());
            $this->skuRepository->syncComponentes($kit, $dados->componentesParaSync());

            return $kit;
        });
    }

    /**
     * Exclui o kit e, se o produto dele não tiver outros SKUs, o produto também.
     * As movimentações de estoque ficam nos componentes, então o histórico não se perde.
     */
    public function excluir(Sku $kit): void
    {
        DB::transaction(function () use ($kit): void {
            $produto = $kit->produto;
            $this->skuRepository->deleteMany([$kit->id]);

            if ($this->skuRepository->countOf($produto) === 0) {
                $this->produtoRepository->delete($produto);
            }
        });
    }
}
