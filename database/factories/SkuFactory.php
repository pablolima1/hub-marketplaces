<?php

namespace Database\Factories;

use App\Models\Produto;
use App\Models\Sku;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sku>
 */
class SkuFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var string $cor */
        $cor = fake()->randomElement(['Preto', 'Branco', 'Azul', 'Vermelho']);
        /** @var string $tamanho */
        $tamanho = fake()->randomElement(['P', 'M', 'G', 'GG']);

        return [
            'produto_id' => Produto::factory(),
            'codigo' => fake()->unique()->bothify('SKU-####-??'),
            'nome_variacao' => "{$cor} / {$tamanho}",
            'atributos' => ['cor' => $cor, 'tamanho' => $tamanho],
            'gtin' => fake()->optional()->ean13(),
            'kit' => false,
            'custo_medio' => fake()->numberBetween(500, 15000),
            'preco_referencia' => fake()->numberBetween(2000, 40000),
            'estoque_minimo' => fake()->numberBetween(0, 10),
            'peso_gramas' => fake()->numberBetween(50, 3000),
            'altura_cm' => fake()->randomFloat(2, 1, 50),
            'largura_cm' => fake()->randomFloat(2, 5, 50),
            'comprimento_cm' => fake()->randomFloat(2, 5, 60),
            'ativo' => true,
        ];
    }

    /**
     * Kit sem variação nem custo próprio (o custo vem dos componentes).
     */
    public function kit(): static
    {
        return $this->state([
            'kit' => true,
            'codigo' => fake()->unique()->bothify('KIT-####-??'),
            'nome_variacao' => null,
            'atributos' => null,
            'custo_medio' => 0,
        ]);
    }

    public function inativo(): static
    {
        return $this->state(['ativo' => false]);
    }
}
