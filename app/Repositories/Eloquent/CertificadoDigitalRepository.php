<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\CertificadoDigital;
use App\Models\DfeSincronizacao;
use App\Repositories\Contracts\CertificadoDigitalRepositoryInterface;

/**
 * Implementação Eloquent. Sem regra de negócio aqui.
 */
final class CertificadoDigitalRepository implements CertificadoDigitalRepositoryInterface
{
    public function current(): ?CertificadoDigital
    {
        return CertificadoDigital::query()->latest('id')->first();
    }

    public function replace(array $attributes): CertificadoDigital
    {
        CertificadoDigital::query()->delete();

        return CertificadoDigital::query()->create($attributes);
    }

    public function deleteAll(): void
    {
        CertificadoDigital::query()->delete();
    }

    public function sincronizacaoFor(string $cnpj): DfeSincronizacao
    {
        return DfeSincronizacao::query()->firstOrCreate(['cnpj' => $cnpj]);
    }

    public function updateSincronizacao(DfeSincronizacao $sincronizacao, array $attributes): DfeSincronizacao
    {
        $sincronizacao->update($attributes);

        return $sincronizacao;
    }
}
