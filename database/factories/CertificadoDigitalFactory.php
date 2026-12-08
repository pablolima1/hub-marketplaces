<?php

namespace Database\Factories;

use App\Models\CertificadoDigital;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Certificado "de mentira" (o .pfx não é válido): serve para testes que usam um cliente SEFAZ falso.
 *
 * @extends Factory<CertificadoDigital>
 */
class CertificadoDigitalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cnpj' => '12345678000195',
            'titular' => 'EMPRESA EXEMPLO MEI:12345678000195',
            'uf' => 'SP',
            'valido_ate' => now()->addYear(),
            'pfx' => base64_encode('pfx-de-teste'),
            'senha' => 'senha-de-teste',
        ];
    }
}
