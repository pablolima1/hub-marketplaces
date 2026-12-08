<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\NotaEntradaSituacao;
use App\Models\NotaEntrada;
use Spatie\LaravelData\Data;

/**
 * NF-e de entrada na listagem. Tipo TS: App.Data.NotaEntradaData
 */
final class NotaEntradaData extends Data
{
    public function __construct(
        public int $id,
        public string $chave,
        public string $emitente_cnpj,
        public string $emitente_nome,
        public int $numero,
        public int $serie,
        public string $emitida_em,
        public int $valor_total,
        public NotaEntradaSituacao $situacao,
    ) {}

    public static function fromModel(NotaEntrada $nota): self
    {
        return new self(
            id: $nota->id,
            chave: $nota->chave,
            emitente_cnpj: $nota->emitente_cnpj,
            emitente_nome: $nota->emitente_nome,
            numero: $nota->numero,
            serie: $nota->serie,
            emitida_em: $nota->emitida_em->toIso8601String(),
            valor_total: $nota->valor_total,
            situacao: $nota->situacao,
        );
    }
}
