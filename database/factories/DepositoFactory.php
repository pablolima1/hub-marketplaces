<?php

namespace Database\Factories;

use App\Enums\DepositoTipo;
use App\Models\Deposito;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deposito>
 */
class DepositoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => 'Depósito '.fake()->unique()->city(),
            'tipo' => DepositoTipo::Proprio,
            'padrao' => false,
            'ativo' => true,
        ];
    }

    public function fulfillment(): static
    {
        return $this->state(['tipo' => DepositoTipo::Fulfillment]);
    }
}
