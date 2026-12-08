<?php

declare(strict_types=1);

namespace Tests\Fakes;

/**
 * XMLs mínimos no formato da distribuição de DF-e (só as tags que o hub lê).
 */
final class NfeXmlExemplos
{
    public const string CHAVE = '35261298765432000110550010000012341123456789';

    public static function resumo(string $chave = self::CHAVE, string $situacao = '1'): string
    {
        return <<<XML
            <resNFe xmlns="http://www.portalfiscal.inf.br/nfe" versao="1.01">
              <chNFe>{$chave}</chNFe>
              <CNPJ>98765432000110</CNPJ>
              <xNome>DISTRIBUIDORA EXEMPLO LTDA</xNome>
              <IE>123456789</IE>
              <dhEmi>2026-12-01T10:30:00-03:00</dhEmi>
              <tpNF>1</tpNF>
              <vNF>1534.90</vNF>
              <cSitNFe>{$situacao}</cSitNFe>
            </resNFe>
            XML;
    }

    public static function completa(string $chave = self::CHAVE): string
    {
        return <<<XML
            <nfeProc xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00">
              <NFe>
                <infNFe Id="NFe{$chave}" versao="4.00">
                  <ide><nNF>1234</nNF><serie>1</serie><dhEmi>2026-12-01T10:30:00-03:00</dhEmi><tpNF>1</tpNF></ide>
                  <emit><CNPJ>98765432000110</CNPJ><xNome>DISTRIBUIDORA EXEMPLO LTDA</xNome></emit>
                  <dest><CNPJ>12345678000195</CNPJ><xNome>LOJA EXEMPLO</xNome></dest>
                  <total><ICMSTot><vProd>1500.00</vProd><vNF>1534.90</vNF></ICMSTot></total>
                </infNFe>
              </NFe>
              <protNFe><infProt><chNFe>{$chave}</chNFe><cStat>100</cStat></infProt></protNFe>
            </nfeProc>
            XML;
    }

    public static function evento(string $tipo = '110111', string $chave = self::CHAVE): string
    {
        return <<<XML
            <resEvento xmlns="http://www.portalfiscal.inf.br/nfe" versao="1.01">
              <cOrgao>35</cOrgao>
              <CNPJ>98765432000110</CNPJ>
              <chNFe>{$chave}</chNFe>
              <dhEvento>2026-12-02T09:00:00-03:00</dhEvento>
              <tpEvento>{$tipo}</tpEvento>
            </resEvento>
            XML;
    }

    /**
     * NF-e completa com itens. Valores em reais com ponto decimal, como no XML.
     *
     * @param  list<array{codigo: string, descricao?: string, gtin?: string, unidade?: string, quantidade: string,
     *     vProd: string, vDesc?: string, vFrete?: string, vIPI?: string, vICMSST?: string}>  $itens
     */
    public static function comItens(array $itens, string $chave = self::CHAVE): string
    {
        $dets = '';

        foreach ($itens as $i => $item) {
            $numero = $i + 1;
            $opcionais = '';

            foreach (['vFrete', 'vDesc'] as $tag) {
                if (isset($item[$tag])) {
                    $opcionais .= "<{$tag}>{$item[$tag]}</{$tag}>";
                }
            }

            $ipi = isset($item['vIPI']) ? "<IPI><IPITrib><vIPI>{$item['vIPI']}</vIPI></IPITrib></IPI>" : '';
            $st = isset($item['vICMSST']) ? "<vICMSST>{$item['vICMSST']}</vICMSST>" : '';
            $gtin = $item['gtin'] ?? 'SEM GTIN';
            $descricao = $item['descricao'] ?? "Produto {$numero}";
            $unidade = $item['unidade'] ?? 'UN';

            $dets .= <<<XML
                <det nItem="{$numero}">
                  <prod>
                    <cProd>{$item['codigo']}</cProd><cEAN>{$gtin}</cEAN><xProd>{$descricao}</xProd>
                    <uCom>{$unidade}</uCom><qCom>{$item['quantidade']}</qCom><vProd>{$item['vProd']}</vProd>{$opcionais}
                  </prod>
                  <imposto><ICMS><ICMS10>{$st}</ICMS10></ICMS>{$ipi}</imposto>
                </det>
                XML;
        }

        return <<<XML
            <nfeProc xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00">
              <NFe><infNFe Id="NFe{$chave}" versao="4.00">
                <ide><nNF>1234</nNF><serie>1</serie><dhEmi>2026-12-01T10:30:00-03:00</dhEmi></ide>
                <emit><CNPJ>98765432000110</CNPJ><xNome>DISTRIBUIDORA EXEMPLO LTDA</xNome></emit>
                {$dets}
                <total><ICMSTot><vNF>1534.90</vNF></ICMSTot></total>
              </infNFe></NFe>
            </nfeProc>
            XML;
    }
}
