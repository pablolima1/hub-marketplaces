<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ClienteStatus;
use App\Enums\Uf;
use App\Models\Cliente;
use Spatie\LaravelData\Data;

/**
 * Cliente enviado ao front (listagem e edição). Valores sem máscara.
 * Tipo TS gerado: App.Data.ClienteData
 */
final class ClienteData extends Data
{
    public function __construct(
        public int $id,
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
        public string $created_at,
    ) {}

    public static function fromModel(Cliente $cliente): self
    {
        return new self(
            id: $cliente->id,
            nome: $cliente->nome,
            cpf_cnpj: $cliente->cpf_cnpj,
            telefone: $cliente->telefone,
            email: $cliente->email,
            cep: $cliente->cep,
            logradouro: $cliente->logradouro,
            numero: $cliente->numero,
            complemento: $cliente->complemento,
            bairro: $cliente->bairro,
            cidade: $cliente->cidade,
            uf: $cliente->uf,
            status: $cliente->status,
            created_at: $cliente->created_at?->toIso8601String() ?? '',
        );
    }
}
