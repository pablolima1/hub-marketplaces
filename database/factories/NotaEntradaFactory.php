<?php

namespace Database\Factories;

use App\Enums\NotaEntradaSituacao;
use App\Models\NotaEntrada;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotaEntrada>
 */
class NotaEntradaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cnpj = fake()->numerify('##############');
        $numero = fake()->numberBetween(1, 999999);

        return [
            'chave' => '35'.now()->format('ym').$cnpj.'55'.'001'.str_pad((string) $numero, 9, '0', STR_PAD_LEFT).'1'.fake()->numerify('#########'),
            'nsu' => fake()->unique()->numberBetween(1, 999999),
            'emitente_cnpj' => $cnpj,
            'emitente_nome' => fake()->company(),
            'numero' => $numero,
            'serie' => 1,
            'emitida_em' => fake()->dateTimeBetween('-30 days'),
            'valor_total' => fake()->numberBetween(5000, 500000),
            'situacao' => NotaEntradaSituacao::Disponivel,
            'origem' => 'sefaz',
            'ciencia_em' => now(),
            'xml' => '<nfeProc/>',
        ];
    }

    public function resumo(): static
    {
        return $this->state(['situacao' => NotaEntradaSituacao::Resumo, 'ciencia_em' => null, 'xml' => null]);
    }
}
