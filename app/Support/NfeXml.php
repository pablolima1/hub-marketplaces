<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use InvalidArgumentException;

/**
 * Leitura dos documentos da distribuição de DF-e (resumo e XML completo da NF-e, e eventos).
 *
 * Só extrai o que o hub usa; os itens da nota são lidos na conferência.
 */
final class NfeXml
{
    /** Evento de cancelamento da NF-e pelo emitente. */
    public const string EVENTO_CANCELAMENTO = '110111';

    /** Situação "cancelada" no resumo (cSitNFe). */
    private const string SITUACAO_CANCELADA = '3';

    /**
     * Cabeçalho de uma NF-e a partir do resumo (resNFe) ou do XML completo (nfeProc/NFe).
     *
     * @return array{chave: string, emitente_cnpj: string, emitente_nome: string, numero: int, serie: int,
     *     emitida_em: CarbonImmutable, valor_total: int, cancelada: bool, completa: bool}
     *
     * @throws InvalidArgumentException quando o XML não é uma NF-e
     */
    public static function cabecalho(string $xml): array
    {
        $dom = self::load($xml);
        $completa = $dom->getElementsByTagName('infNFe')->length > 0;

        if (! $completa && $dom->getElementsByTagName('resNFe')->length === 0) {
            throw new InvalidArgumentException('O XML não é uma NF-e.');
        }

        $chave = $completa
            ? self::chaveDoInfNFe($dom)
            : self::texto($dom, 'chNFe');

        $emitente = $completa ? self::elemento($dom, 'emit') : self::elemento($dom, 'resNFe');

        return [
            'chave' => $chave,
            'emitente_cnpj' => self::texto($emitente, 'CNPJ', obrigatorio: false) ?: self::texto($emitente, 'CPF'),
            'emitente_nome' => self::texto($emitente, 'xNome'),
            'numero' => $completa ? (int) self::texto($dom, 'nNF') : (int) substr($chave, 25, 9),
            'serie' => $completa ? (int) self::texto($dom, 'serie') : (int) substr($chave, 22, 3),
            'emitida_em' => CarbonImmutable::parse(self::texto($dom, 'dhEmi'))->setTimezone(config()->string('app.timezone')),
            'valor_total' => Money::toCents(self::texto($dom, 'vNF')) ?? 0,
            'cancelada' => ! $completa && self::texto($dom, 'cSitNFe', obrigatorio: false) === self::SITUACAO_CANCELADA,
            'completa' => $completa,
        ];
    }

    /**
     * Itens do XML completo da NF-e. O custo total já inclui o que o emitente rateou no item
     * (frete, seguro, outras despesas, IPI e ICMS-ST) e desconta o desconto: para MEI (sem crédito de
     * imposto) é o quanto o item custou de fato.
     *
     * @return list<array{numero: int, codigo: string, descricao: string, gtin: string|null, unidade: string,
     *     quantidade: string, custo_total: int}>
     *
     * @throws InvalidArgumentException quando o XML não é uma NF-e completa
     */
    public static function itens(string $xml): array
    {
        $dom = self::load($xml);
        $itens = [];

        if ($dom->getElementsByTagName('infNFe')->length === 0) {
            throw new InvalidArgumentException('O XML não é uma NF-e completa.');
        }

        foreach ($dom->getElementsByTagName('det') as $det) {
            $prod = self::elemento($det, 'prod');
            $imposto = $det->getElementsByTagName('imposto')->item(0);
            $valor = fn (DOMElement $contexto, string $tag): int => Money::toCents(self::texto($contexto, $tag, obrigatorio: false)) ?? 0;

            $custo = $valor($prod, 'vProd') - $valor($prod, 'vDesc')
                + $valor($prod, 'vFrete') + $valor($prod, 'vSeg') + $valor($prod, 'vOutro');

            if ($imposto instanceof DOMElement) {
                $custo += $valor($imposto, 'vIPI') + $valor($imposto, 'vICMSST') + $valor($imposto, 'vFCPST');
            }

            $gtin = self::texto($prod, 'cEAN', obrigatorio: false);

            $itens[] = [
                'numero' => (int) $det->getAttribute('nItem'),
                'codigo' => self::texto($prod, 'cProd'),
                'descricao' => self::texto($prod, 'xProd'),
                'gtin' => ctype_digit($gtin) ? $gtin : null,
                'unidade' => self::texto($prod, 'uCom'),
                'quantidade' => self::texto($prod, 'qCom'),
                'custo_total' => max(0, $custo),
            ];
        }

        return $itens;
    }

    /**
     * CNPJ (ou CPF) do destinatário do XML completo da NF-e, ou null se a nota não tem destinatário identificado.
     *
     * @throws InvalidArgumentException quando o XML é inválido
     */
    public static function destinatario(string $xml): ?string
    {
        $dest = self::load($xml)->getElementsByTagName('dest')->item(0);

        if (! $dest instanceof DOMElement) {
            return null;
        }

        $documento = self::texto($dest, 'CNPJ', obrigatorio: false) ?: self::texto($dest, 'CPF', obrigatorio: false);

        return $documento === '' ? null : $documento;
    }

    /**
     * Chave e tipo de um evento (resEvento ou procEventoNFe).
     *
     * @return array{chave: string, tipo: string}
     */
    public static function evento(string $xml): array
    {
        $dom = self::load($xml);

        return [
            'chave' => self::texto($dom, 'chNFe'),
            'tipo' => self::texto($dom, 'tpEvento'),
        ];
    }

    /**
     * Tipo do documento pelo schema informado na distribuição (ex.: "resNFe_v1.01.xsd").
     *
     * @return 'resumo'|'nfe'|'evento'|null
     */
    public static function tipoPorSchema(string $schema): ?string
    {
        return match (true) {
            str_starts_with($schema, 'resNFe') => 'resumo',
            str_starts_with($schema, 'procNFe') => 'nfe',
            str_starts_with($schema, 'resEvento'), str_starts_with($schema, 'procEventoNFe') => 'evento',
            default => null,
        };
    }

    private static function load(string $xml): DOMDocument
    {
        $dom = new DOMDocument;

        // Remove o BOM do UTF-8, comum em XML salvo por programas do Windows.
        $xml = preg_replace('/^\xEF\xBB\xBF/', '', $xml) ?? $xml;

        if (trim($xml) === '' || ! @$dom->loadXML($xml, LIBXML_NONET)) {
            throw new InvalidArgumentException('XML inválido.');
        }

        return $dom;
    }

    private static function chaveDoInfNFe(DOMDocument $dom): string
    {
        $infNFe = self::elemento($dom, 'infNFe');

        return substr($infNFe->getAttribute('Id'), 3);
    }

    private static function elemento(DOMDocument|DOMElement $contexto, string $tag): DOMElement
    {
        $elemento = $contexto->getElementsByTagName($tag)->item(0);

        if (! $elemento instanceof DOMElement) {
            throw new InvalidArgumentException("Tag {$tag} não encontrada no XML.");
        }

        return $elemento;
    }

    private static function texto(DOMDocument|DOMElement $contexto, string $tag, bool $obrigatorio = true): string
    {
        $elemento = $contexto->getElementsByTagName($tag)->item(0);

        if ($elemento === null) {
            if ($obrigatorio) {
                throw new InvalidArgumentException("Tag {$tag} não encontrada no XML.");
            }

            return '';
        }

        return trim($elemento->textContent);
    }
}
