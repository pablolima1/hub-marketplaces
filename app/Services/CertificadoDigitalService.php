<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Uf;
use App\Models\CertificadoDigital;
use App\Repositories\Contracts\CertificadoDigitalRepositoryInterface;
use App\Services\Contracts\SefazClientInterface;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Cadastro do certificado digital A1 da empresa (há no máximo um).
 */
final class CertificadoDigitalService
{
    public function __construct(
        private readonly CertificadoDigitalRepositoryInterface $certificadoRepository,
        private readonly SefazClientInterface $sefaz,
    ) {}

    public function atual(): ?CertificadoDigital
    {
        return $this->certificadoRepository->current();
    }

    /**
     * Valida o arquivo com a senha (lendo CNPJ, titular e validade) e substitui o certificado atual.
     *
     * @param  string  $pfx  Conteúdo binário do arquivo .pfx/.p12
     *
     * @throws ValidationException arquivo ilegível, senha errada, sem CNPJ ou vencido
     */
    public function salvar(string $pfx, string $senha, Uf $uf): CertificadoDigital
    {
        try {
            $dados = $this->sefaz->lerCertificado($pfx, $senha);
        } catch (InvalidArgumentException $erro) {
            throw ValidationException::withMessages(['certificado' => $erro->getMessage()]);
        }

        if ($dados['valido_ate'] < now()) {
            throw ValidationException::withMessages(['certificado' => 'Este certificado está vencido.']);
        }

        return $this->certificadoRepository->replace([
            'cnpj' => $dados['cnpj'],
            'titular' => $dados['titular'],
            'uf' => $uf->value,
            'valido_ate' => $dados['valido_ate'],
            'pfx' => base64_encode($pfx),
            'senha' => $senha,
        ]);
    }

    public function remover(): void
    {
        $this->certificadoRepository->deleteAll();
    }
}
