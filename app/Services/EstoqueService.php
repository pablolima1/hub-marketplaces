<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MovimentacaoEstoqueTipo;
use App\Models\Deposito;
use App\Models\KitComponente;
use App\Models\MovimentacaoEstoque;
use App\Models\Sku;
use App\Models\User;
use App\Repositories\Contracts\EstoqueRepositoryInterface;
use App\Repositories\Contracts\SkuRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Regras de movimentação de estoque.
 *
 * Toda alteração de saldo grava uma linha em `movimentacoes_estoque` (o histórico) e atualiza `estoques`
 * (o saldo atual) na mesma transação, com lock na linha do saldo para não perder vendas simultâneas.
 *
 * Kits não têm saldo próprio: vendas, cancelamentos e devoluções de um kit movimentam os componentes,
 * e o disponível do kit é calculado a partir deles.
 */
final class EstoqueService
{
    /**
     * Tipos aceitos em entrada(). Venda só sai; ajuste usa ajustar().
     */
    private const TIPOS_ENTRADA = [
        MovimentacaoEstoqueTipo::Entrada,
        MovimentacaoEstoqueTipo::Cancelamento,
        MovimentacaoEstoqueTipo::Devolucao,
    ];

    public function __construct(
        private readonly EstoqueRepositoryInterface $estoqueRepository,
        private readonly SkuRepositoryInterface $skuRepository,
    ) {}

    /**
     * Dá entrada no estoque. Em uma entrada (compra) com custo informado, recalcula o custo médio do SKU.
     * Cancelamento e devolução de kit devolvem os componentes.
     *
     * @param  int|null  $custoUnitario  Centavos. Só é usado no tipo Entrada.
     * @return Collection<int, MovimentacaoEstoque> Uma movimentação por SKU afetado
     *
     * @throws InvalidArgumentException
     */
    public function entrada(
        Sku $sku,
        int $quantidade,
        MovimentacaoEstoqueTipo $tipo = MovimentacaoEstoqueTipo::Entrada,
        ?int $custoUnitario = null,
        ?Model $origem = null,
        ?User $user = null,
        ?string $observacao = null,
        ?Deposito $deposito = null,
    ): Collection {
        $this->assertQuantidadePositiva($quantidade);

        if (! in_array($tipo, self::TIPOS_ENTRADA, true)) {
            throw new InvalidArgumentException("O tipo {$tipo->label()} não é uma entrada de estoque.");
        }

        if ($sku->kit && $tipo === MovimentacaoEstoqueTipo::Entrada) {
            throw new InvalidArgumentException('Kits não recebem entrada: dê entrada nos componentes.');
        }

        if ($custoUnitario !== null && $custoUnitario < 0) {
            throw new InvalidArgumentException('O custo unitário não pode ser negativo.');
        }

        return DB::transaction(function () use ($sku, $quantidade, $tipo, $custoUnitario, $origem, $user, $observacao, $deposito): Collection {
            $deposito ??= $this->estoqueRepository->defaultDeposito();

            if ($tipo === MovimentacaoEstoqueTipo::Entrada && $custoUnitario !== null) {
                $this->atualizarCustoMedio($sku, $quantidade, $custoUnitario);
            }

            return $this->explodir($sku, $quantidade)->map(
                fn (array $item): MovimentacaoEstoque => $this->movimentar(
                    sku: $item['sku'],
                    deposito: $deposito,
                    tipo: $tipo,
                    quantidade: $item['quantidade'],
                    custoUnitario: $tipo === MovimentacaoEstoqueTipo::Entrada
                        ? ($custoUnitario ?? $item['sku']->custo_medio)
                        : $item['sku']->custo_medio,
                    origem: $origem,
                    user: $user,
                    observacao: $observacao,
                ),
            );
        });
    }

    /**
     * Baixa o estoque por venda. Venda de kit baixa os componentes. O saldo pode ficar negativo
     * (venda acima do saldo), porque a venda já aconteceu no marketplace.
     *
     * Grava o custo médio do momento em `custo_unitario`, base do custo dos produtos vendidos.
     *
     * @return Collection<int, MovimentacaoEstoque> Uma movimentação por SKU afetado
     *
     * @throws InvalidArgumentException
     */
    public function saida(
        Sku $sku,
        int $quantidade,
        ?Model $origem = null,
        ?User $user = null,
        ?string $observacao = null,
        ?Deposito $deposito = null,
    ): Collection {
        $this->assertQuantidadePositiva($quantidade);

        return DB::transaction(function () use ($sku, $quantidade, $origem, $user, $observacao, $deposito): Collection {
            $deposito ??= $this->estoqueRepository->defaultDeposito();

            return $this->explodir($sku, $quantidade)->map(
                fn (array $item): MovimentacaoEstoque => $this->movimentar(
                    sku: $item['sku'],
                    deposito: $deposito,
                    tipo: MovimentacaoEstoqueTipo::Venda,
                    quantidade: -$item['quantidade'],
                    custoUnitario: $item['sku']->custo_medio,
                    origem: $origem,
                    user: $user,
                    observacao: $observacao,
                ),
            );
        });
    }

    /**
     * Ajusta a quantidade física para o valor contado (inventário). Não mexe no custo médio.
     *
     * @return MovimentacaoEstoque|null null quando a contagem bate com o saldo atual
     *
     * @throws InvalidArgumentException
     */
    public function ajustar(
        Sku $sku,
        int $quantidadeContada,
        ?User $user = null,
        ?string $observacao = null,
        ?Deposito $deposito = null,
    ): ?MovimentacaoEstoque {
        if ($sku->kit) {
            throw new InvalidArgumentException('Kits não têm saldo próprio: ajuste os componentes.');
        }

        if ($quantidadeContada < 0) {
            throw new InvalidArgumentException('A quantidade contada não pode ser negativa.');
        }

        return DB::transaction(function () use ($sku, $quantidadeContada, $user, $observacao, $deposito): ?MovimentacaoEstoque {
            $deposito ??= $this->estoqueRepository->defaultDeposito();
            $diferenca = $quantidadeContada - $this->estoqueRepository->lockOrCreate($sku, $deposito)->quantidade_fisica;

            if ($diferenca === 0) {
                return null;
            }

            return $this->movimentar(
                sku: $sku,
                deposito: $deposito,
                tipo: MovimentacaoEstoqueTipo::Ajuste,
                quantidade: $diferenca,
                custoUnitario: $sku->custo_medio,
                origem: null,
                user: $user,
                observacao: $observacao,
            );
        });
    }

    /**
     * Quantidade disponível para venda no depósito (física − reservada).
     *
     * Para kit: quantos kits completos dá para montar com os componentes (nunca negativo; 0 se não tiver componentes).
     */
    public function disponivel(Sku $sku, ?Deposito $deposito = null): int
    {
        if (! $sku->kit) {
            return $this->disponivelPorSku([$sku->id], $deposito)[$sku->id];
        }

        $sku->setRelation('componentes', $this->skuRepository->componentsOf($sku));

        return $this->disponivelDosKits(collect([$sku]), $deposito)[$sku->id];
    }

    /**
     * Disponível (física − reservada) de vários SKUs simples em uma consulta. SKU sem estoque vale 0.
     *
     * @param  list<int>  $skuIds
     * @return array<int, int> sku_id => disponível
     */
    public function disponivelPorSku(array $skuIds, ?Deposito $deposito = null): array
    {
        if ($skuIds === []) {
            return [];
        }

        return $this->estoqueRepository->disponivelBySku($skuIds, $deposito ?? $this->estoqueRepository->defaultDeposito());
    }

    /**
     * Quantos kits completos dá para montar com os componentes, para vários kits em uma consulta.
     * Nunca negativo; 0 para kit sem componentes. Os kits devem vir com `componentes` carregados.
     *
     * @param  Collection<int, Sku>  $kits
     * @return array<int, int> kit_id => disponível
     */
    public function disponivelDosKits(Collection $kits, ?Deposito $deposito = null): array
    {
        $componenteIds = array_values($kits
            ->flatMap(fn (Sku $kit): array => $kit->componentes->map(fn (Sku $componente): int => $componente->id)->all())
            ->unique()
            ->all());

        $disponivel = $this->disponivelPorSku($componenteIds, $deposito);

        return $kits->mapWithKeys(fn (Sku $kit): array => [
            $kit->id => max(0, (int) ($kit->componentes->min(
                fn (Sku $componente): int => intdiv($disponivel[$componente->id] ?? 0, $this->quantidadeNoKit($componente)),
            ) ?? 0)),
        ])->all();
    }

    /**
     * Grava a movimentação e atualiza o saldo do SKU no depósito (com lock na linha do saldo).
     */
    private function movimentar(
        Sku $sku,
        Deposito $deposito,
        MovimentacaoEstoqueTipo $tipo,
        int $quantidade,
        ?int $custoUnitario,
        ?Model $origem,
        ?User $user,
        ?string $observacao,
    ): MovimentacaoEstoque {
        $estoque = $this->estoqueRepository->lockOrCreate($sku, $deposito);
        $saldoApos = $estoque->quantidade_fisica + $quantidade;

        $this->estoqueRepository->updateQuantidadeFisica($estoque, $saldoApos);

        return $this->estoqueRepository->createMovimentacao([
            'sku_id' => $sku->id,
            'deposito_id' => $deposito->id,
            'tipo' => $tipo,
            'quantidade' => $quantidade,
            'saldo_apos' => $saldoApos,
            'custo_unitario' => $custoUnitario,
            'origem_type' => $origem?->getMorphClass(),
            'origem_id' => $origem?->getKey(),
            'user_id' => $user?->id,
            'observacao' => $observacao,
        ]);
    }

    /**
     * Custo médio ponderado: (saldo × custo atual + entrada × custo da entrada) ÷ (saldo + entrada).
     * Com saldo zerado ou negativo, o custo da entrada passa a ser o custo médio.
     */
    private function atualizarCustoMedio(Sku $sku, int $quantidade, int $custoUnitario): void
    {
        $sku = $this->skuRepository->lockForUpdate($sku);
        $saldoAtual = $this->estoqueRepository->totalQuantidadeFisica($sku);

        $custoMedio = $saldoAtual <= 0
            ? $custoUnitario
            : (int) round(($saldoAtual * $sku->custo_medio + $quantidade * $custoUnitario) / ($saldoAtual + $quantidade));

        $this->skuRepository->updateCustoMedio($sku, $custoMedio);
    }

    /**
     * SKUs que de fato têm saldo para a quantidade pedida: o próprio SKU ou, se for kit, os componentes
     * (em ordem de id, para os locks serem sempre tomados na mesma ordem e evitar deadlock).
     *
     * @return Collection<int, array{sku: Sku, quantidade: int}>
     *
     * @throws InvalidArgumentException
     */
    private function explodir(Sku $sku, int $quantidade): Collection
    {
        if (! $sku->kit) {
            return collect([['sku' => $sku, 'quantidade' => $quantidade]]);
        }

        $componentes = $this->skuRepository->componentsOf($sku);

        if ($componentes->isEmpty()) {
            throw new InvalidArgumentException("O kit {$sku->codigo} não tem componentes cadastrados.");
        }

        return $componentes->toBase()->map(fn (Sku $componente): array => [
            'sku' => $componente,
            'quantidade' => $quantidade * $this->quantidadeNoKit($componente),
        ]);
    }

    private function quantidadeNoKit(Sku $componente): int
    {
        /** @var KitComponente $pivot */
        $pivot = $componente->getRelation('pivot');

        return $pivot->quantidade;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function assertQuantidadePositiva(int $quantidade): void
    {
        if ($quantidade <= 0) {
            throw new InvalidArgumentException('A quantidade deve ser maior que zero.');
        }
    }
}
