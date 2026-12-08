<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Deposito;
use App\Models\Estoque;
use App\Models\MovimentacaoEstoque;
use App\Models\Sku;
use App\Repositories\Contracts\EstoqueRepositoryInterface;

/**
 * Implementação Eloquent do repositório de estoque. Sem regra de negócio aqui (isso fica no EstoqueService).
 */
final class EstoqueRepository implements EstoqueRepositoryInterface
{
    public function defaultDeposito(): Deposito
    {
        return Deposito::query()->where('padrao', true)->sole();
    }

    public function lockOrCreate(Sku $sku, Deposito $deposito): Estoque
    {
        $estoque = Estoque::query()->createOrFirst(['sku_id' => $sku->id, 'deposito_id' => $deposito->id]);

        return Estoque::query()->lockForUpdate()->findOrFail($estoque->id);
    }

    public function updateQuantidadeFisica(Estoque $estoque, int $quantidadeFisica): Estoque
    {
        $estoque->update(['quantidade_fisica' => $quantidadeFisica]);

        return $estoque;
    }

    public function totalQuantidadeFisica(Sku $sku): int
    {
        return (int) Estoque::query()->whereBelongsTo($sku)->sum('quantidade_fisica');
    }

    public function disponivelBySku(array $skuIds, Deposito $deposito): array
    {
        /** @var array<int, int> $disponivel */
        $disponivel = Estoque::query()
            ->whereBelongsTo($deposito)
            ->whereIn('sku_id', $skuIds)
            ->get(['sku_id', 'quantidade_fisica', 'quantidade_reservada'])
            ->mapWithKeys(fn (Estoque $estoque): array => [$estoque->sku_id => $estoque->quantidade_disponivel])
            ->all();

        return array_replace(array_fill_keys($skuIds, 0), $disponivel);
    }

    public function createMovimentacao(array $attributes): MovimentacaoEstoque
    {
        return MovimentacaoEstoque::query()->create($attributes);
    }
}
