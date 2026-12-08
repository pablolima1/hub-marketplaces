<?php

namespace Database\Factories;

use App\Models\Deposito;
use App\Models\Estoque;
use App\Models\Sku;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Estoque>
 */
class EstoqueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku_id' => Sku::factory(),
            'deposito_id' => Deposito::factory(),
            'quantidade_fisica' => fake()->numberBetween(0, 200),
            'quantidade_reservada' => 0,
        ];
    }
}
