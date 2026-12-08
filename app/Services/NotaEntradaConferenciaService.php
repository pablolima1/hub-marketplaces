<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\NotaConferenciaData;
use App\Data\NotaEntradaData;
use App\Data\NotaItemConferenciaData;
use App\Data\RecebimentoItemFormData;
use App\Data\RecebimentoNotaFormData;
use App\Data\SkuOpcaoData;
use App\Enums\CompraStatus;
use App\Enums\MovimentacaoEstoqueTipo;
use App\Enums\NotaEntradaSituacao;
use App\Models\Compra;
use App\Models\Fornecedor;
use App\Models\FornecedorProduto;
use App\Models\NotaEntrada;
use App\Models\Sku;
use App\Models\User;
use App\Repositories\Contracts\CompraRepositoryInterface;
use App\Repositories\Contracts\EstoqueRepositoryInterface;
use App\Repositories\Contracts\FornecedorRepositoryInterface;
use App\Repositories\Contracts\NotaEntradaRepositoryInterface;
use App\Repositories\Contracts\SkuRepositoryInterface;
use App\Support\NfeXml;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Conferência de uma NF-e de entrada: liga cada item da nota a um SKU e, ao receber, cria a compra
 * e dá entrada no estoque (custo médio) pelo EstoqueService.
 *
 * Quantidades e custos sempre vêm do XML; do formulário vem só a decisão de cada item (SKU, fator, ignorar).
 * A ligação "código do fornecedor → SKU" fica gravada para sugerir nas próximas notas.
 */
final class NotaEntradaConferenciaService
{
    public function __construct(
        private readonly NotaEntradaRepositoryInterface $notaRepository,
        private readonly FornecedorRepositoryInterface $fornecedorRepository,
        private readonly SkuRepositoryInterface $skuRepository,
        private readonly CompraRepositoryInterface $compraRepository,
        private readonly EstoqueRepositoryInterface $estoqueRepository,
        private readonly EstoqueService $estoqueService,
    ) {}

    /**
     * Itens da nota com a sugestão de SKU: primeiro a memória do fornecedor, depois o GTIN.
     *
     * @throws ValidationException se a nota não está "a conferir"
     */
    public function montar(NotaEntrada $nota): NotaConferenciaData
    {
        $itens = $this->itensDaNota($nota);
        $fornecedor = $this->fornecedorRepository->findByDocumento($nota->emitente_cnpj);
        /** @var Collection<string, FornecedorProduto> $memoria */
        $memoria = $fornecedor === null
            ? new Collection
            : $this->fornecedorRepository->mapeamentos($fornecedor, array_values(array_unique(array_column($itens, 'codigo'))));

        $gtinsSemMemoria = [];

        foreach ($itens as $item) {
            if (! $memoria->has($item['codigo']) && $item['gtin'] !== null) {
                $gtinsSemMemoria[] = $item['gtin'];
            }
        }

        $porGtin = $this->skuRepository->findSimpleByGtins(array_values(array_unique($gtinsSemMemoria)))
            ->unique('gtin')
            ->keyBy('gtin');

        /** @var array<int, array{sku: Sku, fator: int, origem: string}|null> $sugestoes */
        $sugestoes = [];
        $skuIds = [];

        foreach ($itens as $item) {
            $mapeamento = $memoria->get($item['codigo']);
            $skuPorGtin = $item['gtin'] !== null ? $porGtin->get($item['gtin']) : null;

            $sugestoes[$item['numero']] = match (true) {
                $mapeamento !== null && ! $mapeamento->sku->kit => ['sku' => $mapeamento->sku, 'fator' => $mapeamento->fator, 'origem' => 'memoria'],
                $skuPorGtin instanceof Sku => ['sku' => $skuPorGtin, 'fator' => 1, 'origem' => 'gtin'],
                default => null,
            };

            if ($sugestoes[$item['numero']] !== null) {
                $skuIds[] = $sugestoes[$item['numero']]['sku']->id;
            }
        }

        $disponivel = $this->estoqueService->disponivelPorSku(array_values(array_unique($skuIds)));

        return new NotaConferenciaData(
            nota: NotaEntradaData::fromModel($nota),
            itens: array_map(function (array $item) use ($sugestoes, $disponivel): NotaItemConferenciaData {
                $sugestao = $sugestoes[$item['numero']];

                return new NotaItemConferenciaData(
                    numero: $item['numero'],
                    codigo: $item['codigo'],
                    descricao: $item['descricao'],
                    gtin: $item['gtin'],
                    unidade: $item['unidade'],
                    quantidade: $item['quantidade'],
                    custo_total: $item['custo_total'],
                    sku: $sugestao === null ? null : SkuOpcaoData::fromModel($sugestao['sku'], $disponivel[$sugestao['sku']->id] ?? 0),
                    fator: $sugestao['fator'] ?? 1,
                    sugestao: $sugestao['origem'] ?? null,
                );
            }, $itens),
        );
    }

    /**
     * Cria a compra (já recebida), dá entrada no estoque de cada SKU e marca a nota como importada.
     * Itens da nota ligados ao mesmo SKU são somados em um item de compra.
     *
     * @throws ValidationException nota fora de conferência, item sem decisão ou quantidade fracionada
     */
    public function receber(NotaEntrada $nota, RecebimentoNotaFormData $dados, ?User $user): Compra
    {
        $itensDaNota = [];

        foreach ($this->itensDaNota($nota) as $item) {
            $itensDaNota[$item['numero']] = $item;
        }

        $decisoes = [];

        foreach ($dados->itens as $index => $decisao) {
            $decisoes[$decisao->numero] = ['index' => $index, 'decisao' => $decisao];
        }

        if (array_diff_key($itensDaNota, $decisoes) !== [] || array_diff_key($decisoes, $itensDaNota) !== []) {
            throw ValidationException::withMessages(['itens' => 'A nota mudou desde que a tela foi aberta. Recarregue a página.']);
        }

        $recebidos = array_filter($decisoes, fn (array $entrada): bool => ! $entrada['decisao']->ignorar);

        if ($recebidos === []) {
            throw ValidationException::withMessages(['itens' => 'Marque pelo menos um item para entrar no estoque, ou ignore a nota.']);
        }

        $skus = $this->skuRepository->findSimpleWithProduto(array_values(array_unique(array_map(
            fn (array $entrada): int => (int) $entrada['decisao']->sku_id,
            $recebidos,
        ))));

        $porSku = $this->agruparPorSku($recebidos, $itensDaNota, $skus->keys()->all());

        return DB::transaction(function () use ($nota, $porSku, $recebidos, $itensDaNota, $skus, $user): Compra {
            // Trava a nota: dois cliques em "Receber" não podem dar entrada duas vezes.
            if ($this->notaRepository->lockForUpdate($nota)->situacao !== NotaEntradaSituacao::Disponivel) {
                throw ValidationException::withMessages(['nota' => 'Esta nota já foi recebida.']);
            }

            $fornecedor = $this->fornecedor($nota);

            foreach ($recebidos as $numero => $entrada) {
                $this->fornecedorRepository->saveMapeamento(
                    $fornecedor,
                    $itensDaNota[$numero]['codigo'],
                    (int) $entrada['decisao']->sku_id,
                    $entrada['decisao']->fator,
                );
            }

            $compra = $this->compraRepository->create([
                'fornecedor_id' => $fornecedor->id,
                'nota_entrada_id' => $nota->id,
                'deposito_id' => $this->estoqueRepository->defaultDeposito()->id,
                'data' => $nota->emitida_em->toDateString(),
                'numero_nota' => (string) $nota->numero,
                'status' => CompraStatus::Recebida,
                'valor_total' => $nota->valor_total,
                'recebida_em' => now(),
            ], $user);

            foreach ($porSku as $skuId => $totais) {
                $custoUnitario = (int) round($totais['custo_total'] / $totais['quantidade']);
                $item = $this->compraRepository->createItem($compra, [
                    'sku_id' => $skuId,
                    'quantidade' => $totais['quantidade'],
                    'custo_unitario' => $custoUnitario,
                ]);

                $this->estoqueService->entrada(
                    sku: $skus->get($skuId) ?? throw ValidationException::withMessages(['itens' => 'SKU não encontrado.']),
                    quantidade: $totais['quantidade'],
                    tipo: MovimentacaoEstoqueTipo::Entrada,
                    custoUnitario: $custoUnitario,
                    origem: $item,
                    user: $user,
                    observacao: "NF-e {$nota->numero} - {$nota->emitente_nome}",
                );
            }

            $this->notaRepository->update($nota, ['situacao' => NotaEntradaSituacao::Importada]);

            return $compra;
        });
    }

    /**
     * Soma quantidade (já em unidades do SKU) e custo dos itens da nota ligados a cada SKU.
     *
     * @param  array<int, array{index: int, decisao: RecebimentoItemFormData}>  $recebidos
     * @param  array<int, array{numero: int, codigo: string, descricao: string, gtin: string|null, unidade: string, quantidade: string, custo_total: int}>  $itensDaNota
     * @param  array<int, int>  $skuIdsValidos
     * @return array<int, array{quantidade: int, custo_total: int}>
     *
     * @throws ValidationException
     */
    private function agruparPorSku(array $recebidos, array $itensDaNota, array $skuIdsValidos): array
    {
        $porSku = [];
        $erros = [];

        foreach ($recebidos as $numero => $entrada) {
            $decisao = $entrada['decisao'];
            $campo = "itens.{$entrada['index']}";

            if ($decisao->sku_id === null || ! in_array($decisao->sku_id, $skuIdsValidos, true)) {
                $erros["{$campo}.sku_id"] = 'Escolha um SKU simples para este item ou marque para ignorar.';

                continue;
            }

            $unidades = (float) $itensDaNota[$numero]['quantidade'] * $decisao->fator;

            if ($unidades <= 0 || abs($unidades - round($unidades)) > 0.0001) {
                $erros["{$campo}.fator"] = 'A quantidade em unidades precisa ser um número inteiro: ajuste o fator.';

                continue;
            }

            $porSku[$decisao->sku_id] ??= ['quantidade' => 0, 'custo_total' => 0];
            $porSku[$decisao->sku_id]['quantidade'] += (int) round($unidades);
            $porSku[$decisao->sku_id]['custo_total'] += $itensDaNota[$numero]['custo_total'];
        }

        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        return $porSku;
    }

    /**
     * @return list<array{numero: int, codigo: string, descricao: string, gtin: string|null, unidade: string, quantidade: string, custo_total: int}>
     *
     * @throws ValidationException
     */
    private function itensDaNota(NotaEntrada $nota): array
    {
        if ($nota->situacao !== NotaEntradaSituacao::Disponivel || $nota->xml === null) {
            throw ValidationException::withMessages(['nota' => 'Esta nota não está disponível para conferência.']);
        }

        return NfeXml::itens($nota->xml);
    }

    private function fornecedor(NotaEntrada $nota): Fornecedor
    {
        return $this->fornecedorRepository->findByDocumento($nota->emitente_cnpj)
            ?? $this->fornecedorRepository->create([
                'nome' => $nota->emitente_nome,
                'cpf_cnpj' => $nota->emitente_cnpj,
            ]);
    }
}
