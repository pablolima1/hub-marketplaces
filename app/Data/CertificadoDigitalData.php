<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Uf;
use App\Models\CertificadoDigital;
use App\Models\DfeSincronizacao;
use Spatie\LaravelData\Data;

/**
 * Certificado cadastrado e situação da busca de notas na SEFAZ (sem o arquivo nem a senha).
 * Tipo TS: App.Data.CertificadoDigitalData
 */
final class CertificadoDigitalData extends Data
{
    public function __construct(
        public string $cnpj,
        public string $titular,
        public Uf $uf,
        public string $valido_ate,
        public ?string $ultima_consulta_em,
        public ?string $proxima_consulta_em,
        public ?string $ultima_mensagem,
    ) {}

    public static function fromModels(CertificadoDigital $certificado, ?DfeSincronizacao $sincronizacao): self
    {
        return new self(
            cnpj: $certificado->cnpj,
            titular: $certificado->titular,
            uf: Uf::from($certificado->uf),
            valido_ate: $certificado->valido_ate->toIso8601String(),
            ultima_consulta_em: $sincronizacao?->ultima_consulta_em?->toIso8601String(),
            proxima_consulta_em: $sincronizacao?->proxima_consulta_em?->toIso8601String(),
            ultima_mensagem: $sincronizacao?->ultima_mensagem,
        );
    }
}
