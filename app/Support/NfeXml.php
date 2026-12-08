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
