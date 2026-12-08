<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Deposito;
use App\Models\Estoque;
use App\Models\MovimentacaoEstoque;
use App\Models\Sku;
use App\Repositories\Eloquent\EstoqueRepository;
use Illuminate\Container\Attributes\Bind;

/**
 * Acesso a saldos (`estoques`) e ao histórico (`movimentacoes_estoque`).
 * Os Services dependem desta interface, nunca da implementação.
 */
#[Bind(EstoqueRepository::class)]
interface EstoqueRepositoryInterface
{
    /**
     * Depósito usado quando nenhum é informado (o "Próprio", criado pela migration).
     */
    public function defaultDeposito(): Deposito;

    /**
     * Saldo do SKU no depósito com lock de escrita, criando a linha zerada se ainda não existir.
     * Usar dentro de transação.
     */
    public function lockOrCreate(Sku $sku, Deposito $deposito): Estoque;

    public function updateQuantidadeFisica(Estoque $estoque, int $quantidadeFisica): Estoque;

    /**
     * Soma da quantidade física do SKU em todos os depósitos.
     */
    public function totalQuantidadeFisica(Sku $sku): int;

    /**
     * Disponível (física − reservada) de cada SKU no depósito. SKUs sem linha de estoque valem 0.
     *
     * @param  list<int>  $skuIds
     * @return array<int, int> sku_id => disponível
     */
    public function disponivelBySku(array $skuIds, Deposito $deposito): array;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createMovimentacao(array $attributes): MovimentacaoEstoque;
}
