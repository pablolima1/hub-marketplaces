<?php

namespace Database\Factories;

use App\Enums\MovimentacaoEstoqueTipo;
use App\Models\Deposito;
use App\Models\MovimentacaoEstoque;
use App\Models\Sku;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MovimentacaoEstoque>
 */
class MovimentacaoEstoqueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantidade = fake()->numberBetween(1, 50);

        return [
            'sku_id' => Sku::factory(),
            'deposito_id' => Deposito::factory(),
            'tipo' => MovimentacaoEstoqueTipo::Entrada,
            'quantidade' => $quantidade,
            'saldo_apos' => $quantidade,
            'custo_unitario' => fake()->numberBetween(500, 15000),
            'observacao' => null,
        ];
    }
}
