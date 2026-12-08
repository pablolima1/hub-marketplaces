<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Models\CertificadoDigital;
use App\Services\SefazClient;
use Illuminate\Container\Attributes\Bind;
use InvalidArgumentException;
use RuntimeException;

/**
 * Comunicação com a SEFAZ (fronteira externa). Os Services dependem desta interface;
 * nos testes ela é trocada por um cliente falso.
 */
#[Bind(SefazClient::class)]
interface SefazClientInterface
{
    /**
     * Lê o arquivo .pfx e devolve os dados do titular.
     *
     * @return array{cnpj: string, titular: string, valido_ate: \DateTimeInterface}
     *
     * @throws InvalidArgumentException senha incorreta, arquivo inválido ou certificado sem CNPJ
     */
    public function lerCertificado(string $pfx, string $senha): array;

    /**
     * Distribuição de DF-e: documentos após o último NSU lido (até 50 por chamada).
     *
     * @return array{status: string, mensagem: string, ultimo_nsu: int, maximo_nsu: int,
     *     documentos: list<array{nsu: int, schema: string, xml: string}>}
     *
     * @throws RuntimeException falha de comunicação
     */
    public function distribuicao(CertificadoDigital $certificado, int $ultimoNsu): array;

    /**
     * Registra a Ciência da Operação da NF-e (libera o download do XML completo).
     *
     * @return array{status: string, mensagem: string}
     *
     * @throws RuntimeException falha de comunicação
     */
    public function manifestarCiencia(CertificadoDigital $certificado, string $chave): array;
}
