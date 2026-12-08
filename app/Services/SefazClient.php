<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CertificadoDigital;
use App\Services\Contracts\SefazClientInterface;
use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use NFePHP\Common\Certificate;
use NFePHP\NFe\Tools;
use RuntimeException;
use Throwable;

/**
 * Implementação com a biblioteca nfephp-org/sped-nfe.
 */
final class SefazClient implements SefazClientInterface
{
    private const int EVENTO_CIENCIA = 210210;

    public function lerCertificado(string $pfx, string $senha): array
    {
        try {
            $certificado = Certificate::readPfx($pfx, $senha);
        } catch (Throwable) {
            throw new InvalidArgumentException(
                'Não foi possível abrir o certificado. Confira a senha. Se a senha estiver certa, o arquivo pode estar '
                .'em um formato antigo: exporte o certificado de novo (ex.: pelo Windows ou pela certificadora).',
            );
        }

        $cnpj = (string) $certificado->getCnpj();

        if ($cnpj === '') {
            throw new InvalidArgumentException('O certificado não é de pessoa jurídica (e-CNPJ).');
        }

        return [
            'cnpj' => $cnpj,
            'titular' => (string) $certificado->getCompanyName(),
            'valido_ate' => $certificado->getValidTo(),
        ];
    }

    public function distribuicao(CertificadoDigital $certificado, int $ultimoNsu): array
    {
        $resposta = $this->executar(fn (): string => $this->tools($certificado)->sefazDistDFe($ultimoNsu));
        $dom = $this->dom($resposta);

        $documentos = [];

        foreach ($dom->getElementsByTagName('docZip') as $docZip) {
            $xml = gzdecode((string) base64_decode($docZip->textContent, true));

            if ($xml === false) {
                continue;
            }

            $documentos[] = [
                'nsu' => (int) $docZip->getAttribute('NSU'),
                'schema' => $docZip->getAttribute('schema'),
                'xml' => $xml,
            ];
        }

        return [
            'status' => $this->texto($dom, 'cStat'),
            'mensagem' => $this->texto($dom, 'xMotivo'),
            'ultimo_nsu' => (int) $this->texto($dom, 'ultNSU'),
            'maximo_nsu' => (int) $this->texto($dom, 'maxNSU'),
            'documentos' => $documentos,
        ];
    }

    public function manifestarCiencia(CertificadoDigital $certificado, string $chave): array
    {
        $resposta = $this->executar(fn (): string => $this->tools($certificado)->sefazManifesta($chave, self::EVENTO_CIENCIA));
        $dom = $this->dom($resposta);

        // O resultado do evento fica em retEvento/infEvento (o cStat de fora é o do lote).
        $infEvento = $dom->getElementsByTagName('infEvento')->item(0);
        $contexto = $infEvento instanceof DOMElement ? $infEvento : $dom;

        return [
            'status' => $this->texto($contexto, 'cStat'),
            'mensagem' => $this->texto($contexto, 'xMotivo'),
        ];
    }

    private function tools(CertificadoDigital $certificado): Tools
    {
        $config = json_encode([
            'atualizacao' => now()->format('Y-m-d H:i:s'),
            'tpAmb' => config()->integer('nfe.ambiente'),
            'razaosocial' => $certificado->titular,
            'siglaUF' => $certificado->uf,
            'cnpj' => $certificado->cnpj,
            'schemes' => 'PL_009_V4',
            'versao' => '4.00',
        ], JSON_THROW_ON_ERROR);

        $tools = new Tools($config, Certificate::readPfx((string) base64_decode($certificado->pfx, true), $certificado->senha));
        $tools->model(55);

        return $tools;
    }

    /**
     * @param  callable(): string  $chamada
     *
     * @throws RuntimeException
     */
    private function executar(callable $chamada): string
    {
        try {
            return $chamada();
        } catch (Throwable $erro) {
            throw new RuntimeException('Falha na comunicação com a SEFAZ: '.$erro->getMessage(), previous: $erro);
        }
    }

    private function dom(string $xml): DOMDocument
    {
        $dom = new DOMDocument;

        if (! @$dom->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('A SEFAZ devolveu uma resposta inválida.');
        }

        return $dom;
    }

    private function texto(DOMDocument|DOMElement $contexto, string $tag): string
    {
        return trim((string) $contexto->getElementsByTagName($tag)->item(0)?->textContent);
    }
}
