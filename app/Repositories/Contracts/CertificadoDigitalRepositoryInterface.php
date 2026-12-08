<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\CertificadoDigital;
use App\Models\DfeSincronizacao;
use App\Repositories\Eloquent\CertificadoDigitalRepository;
use Illuminate\Container\Attributes\Bind;

/**
 * Certificado digital da empresa (há no máximo um) e o controle da distribuição de DF-e por CNPJ.
 */
#[Bind(CertificadoDigitalRepository::class)]
interface CertificadoDigitalRepositoryInterface
{
    public function current(): ?CertificadoDigital;

    /**
     * Remove o certificado atual (se houver) e grava o novo.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function replace(array $attributes): CertificadoDigital;

    public function deleteAll(): void;

    /**
     * Controle da distribuição do CNPJ, criado zerado na primeira vez.
     */
    public function sincronizacaoFor(string $cnpj): DfeSincronizacao;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateSincronizacao(DfeSincronizacao $sincronizacao, array $attributes): DfeSincronizacao;
}
