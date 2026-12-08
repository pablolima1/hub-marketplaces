<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Models\CertificadoDigital;
use App\Services\Contracts\SefazClientInterface;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

/**
 * Cliente SEFAZ falso: devolve respostas enfileiradas e registra as chamadas.
 */
final class FakeSefazClient implements SefazClientInterface
{
    /** @var list<array{status: string, mensagem: string, ultimo_nsu: int, maximo_nsu: int, documentos: list<array{nsu: int, schema: string, xml: string}>}|RuntimeException> */
    public array $distribuicoes = [];

    /** @var array{status: string, mensagem: string} */
    public array $respostaCiencia = ['status' => '135', 'mensagem' => 'Evento registrado e vinculado a NF-e'];

    /** @var list<int> NSUs pedidos em cada chamada de distribuição */
    public array $nsusConsultados = [];

    /** @var list<string> */
    public array $ciencias = [];

    /** @var array{cnpj: string, titular: string, valido_ate: \DateTimeInterface}|null */
    public ?array $certificado = null;

    public function lerCertificado(string $pfx, string $senha): array
    {
        if ($this->certificado === null || $senha !== 'senha-certa') {
            throw new InvalidArgumentException('Não foi possível abrir o certificado. Confira a senha.');
        }

        return $this->certificado;
    }

    public function distribuicao(CertificadoDigital $certificado, int $ultimoNsu): array
    {
        $this->nsusConsultados[] = $ultimoNsu;
        $resposta = array_shift($this->distribuicoes)
            ?? ['status' => '137', 'mensagem' => 'Nenhum documento localizado', 'ultimo_nsu' => $ultimoNsu, 'maximo_nsu' => $ultimoNsu, 'documentos' => []];

        if ($resposta instanceof RuntimeException) {
            throw $resposta;
        }

        return $resposta;
    }

    public function manifestarCiencia(CertificadoDigital $certificado, string $chave): array
    {
        $this->ciencias[] = $chave;

        return $this->respostaCiencia;
    }

    /**
     * @return array{cnpj: string, titular: string, valido_ate: \DateTimeInterface}
     */
    public static function dadosCertificado(string $validoAte = '+1 year'): array
    {
        return [
            'cnpj' => '12345678000195',
            'titular' => 'LOJA EXEMPLO MEI:12345678000195',
            'valido_ate' => new DateTimeImmutable($validoAte),
        ];
    }
}
