<?php

namespace Database\Factories;

use App\Models\Fornecedor;
use Faker\Provider\pt_BR\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fornecedor>
 */
class FornecedorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Provedor pt_BR do Faker (APP_FAKER_LOCALE=pt_BR) gera CNPJ válido.
        /** @var Company $empresa */
        $empresa = fake()->unique();

        return [
            'nome' => fake()->company(),
            'cpf_cnpj' => $empresa->cnpj(false),
            'telefone' => '11'.fake()->numerify('9########'),
            'email' => fake()->unique()->companyEmail(),
            'observacoes' => null,
            'ativo' => true,
        ];
    }
}
