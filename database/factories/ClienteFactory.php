<?php

namespace Database\Factories;

use App\Enums\ClienteStatus;
use App\Enums\Uf;
use App\Models\Cliente;
use App\Models\User;
use Faker\Provider\pt_BR\Company;
use Faker\Provider\pt_BR\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $pessoaJuridica = fake()->boolean(30);
        // Provedores pt_BR do Faker (APP_FAKER_LOCALE=pt_BR) geram CPF/CNPJ válidos.
        /** @var Person $pessoa */
        $pessoa = fake()->unique();
        /** @var Company $empresa */
        $empresa = fake()->unique();

        return [
            'user_id' => User::factory(),
            'nome' => $pessoaJuridica ? fake()->company() : fake()->name(),
            'cpf_cnpj' => $pessoaJuridica ? $empresa->cnpj(false) : $pessoa->cpf(false),
            'telefone' => '11'.fake()->numerify('9########'),
            'email' => fake()->unique()->safeEmail(),
            'cep' => fake()->numerify('########'),
            'logradouro' => fake()->streetName(),
            'numero' => (string) fake()->buildingNumber(),
            'complemento' => fake()->boolean(30) ? 'Apto '.fake()->numberBetween(1, 300) : null,
            'bairro' => fake()->words(2, true),
            'cidade' => fake()->city(),
            'uf' => fake()->randomElement(Uf::cases()),
            'status' => fake()->randomElement([ClienteStatus::Ativo, ClienteStatus::Ativo, ClienteStatus::Inativo]),
        ];
    }

    public function ativo(): static
    {
        return $this->state(['status' => ClienteStatus::Ativo]);
    }

    public function inativo(): static
    {
        return $this->state(['status' => ClienteStatus::Inativo]);
    }
}
