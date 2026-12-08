<?php

namespace Database\Factories;

use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\Sku;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompraItem>
 */
class CompraItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'compra_id' => Compra::factory(),
            'sku_id' => Sku::factory(),
            'quantidade' => fake()->numberBetween(1, 100),
            'custo_unitario' => fake()->numberBetween(500, 15000),
        ];
    }
}
