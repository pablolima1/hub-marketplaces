<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ClienteStatus;
use App\Enums\Uf;
use Spatie\LaravelData\Data;

/**
 * Dados de entrada para criar/atualizar um cliente.
 *
 * Criado a partir de ClienteRequest::toData() (valores já validados e sem máscara).
 * Também tipa o formulário no front: App.Data.ClienteFormData
 */
final class ClienteFormData extends Data
{
    public function __construct(
        public string $nome,
        public string $cpf_cnpj,
        public ?string $telefone,
        public ?string $email,
        public ?string $cep,
        public ?string $logradouro,
        public ?string $numero,
        public ?string $complemento,
        public ?string $bairro,
        public ?string $cidade,
        public ?Uf $uf,
        public ClienteStatus $status,
    ) {}

    /**
     * Atributos para preencher o Model.
     *
     * @return array<string, mixed>
     */
    public function toModelAttributes(): array
    {
        return [
            'nome' => $this->nome,
            'cpf_cnpj' => $this->cpf_cnpj,
            'telefone' => $this->telefone,
            'email' => $this->email,
            'cep' => $this->cep,
            'logradouro' => $this->logradouro,
            'numero' => $this->numero,
            'complemento' => $this->complemento,
            'bairro' => $this->bairro,
            'cidade' => $this->cidade,
            'uf' => $this->uf,
            'status' => $this->status,
        ];
    }
}
