<?php

namespace Database\Factories;

use App\Enums\CompraStatus;
use App\Models\Compra;
use App\Models\Deposito;
use App\Models\Fornecedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Compra>
 */
class CompraFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fornecedor_id' => Fornecedor::factory(),
            'deposito_id' => fn (): int => Deposito::query()->where('padrao', true)->first()->id
                ?? Deposito::factory()->create(['padrao' => true])->id,
            'data' => fake()->dateTimeBetween('-60 days'),
            'numero_nota' => fake()->optional()->numerify('######'),
            'status' => CompraStatus::Rascunho,
            'valor_frete' => 0,
            'valor_desconto' => 0,
            'valor_total' => 0,
        ];
    }

    public function recebida(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => CompraStatus::Recebida,
            'recebida_em' => now(),
        ]);
    }
}
