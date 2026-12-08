<?php

namespace Database\Seeders;

use App\Enums\MovimentacaoEstoqueTipo;
use App\Models\Deposito;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\Sku;
use Illuminate\Database\Seeder;

/**
 * Catálogo de desenvolvimento: produtos com variações, um kit e saldo inicial no depósito padrão.
 */
class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $deposito = Deposito::query()->where('padrao', true)->firstOrFail();

        Fornecedor::factory()->count(3)->create();

        $skus = Produto::factory()
            ->count(5)
            ->has(Sku::factory()->count(3))
            ->create()
            ->flatMap(fn (Produto $produto) => $produto->skus()->get());

        foreach ($skus as $sku) {
            $quantidade = fake()->numberBetween(0, 80);

            $sku->estoques()->create([
                'deposito_id' => $deposito->id,
                'quantidade_fisica' => $quantidade,
            ]);

            $sku->movimentacoes()->create([
                'deposito_id' => $deposito->id,
                'tipo' => MovimentacaoEstoqueTipo::Entrada,
                'quantidade' => $quantidade,
                'saldo_apos' => $quantidade,
                'custo_unitario' => $sku->custo_medio,
                'observacao' => 'Saldo inicial',
            ]);
        }

        $kit = Sku::factory()->kit()->create([
            'produto_id' => Produto::factory()->create(['nome' => 'Kit promocional'])->id,
        ]);

        $kit->componentes()->attach([
            $skus[0]->id => ['quantidade' => 2],
            $skus[1]->id => ['quantidade' => 1],
        ]);
    }
}
