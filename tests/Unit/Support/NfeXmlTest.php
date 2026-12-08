<?php

use App\Support\NfeXml;
use Tests\Fakes\NfeXmlExemplos;
use Tests\TestCase;

pest()->extend(TestCase::class);

it('lê o cabeçalho do resumo, tirando número e série da chave', function () {
    $cabecalho = NfeXml::cabecalho(NfeXmlExemplos::resumo());

    expect($cabecalho)
        ->chave->toBe(NfeXmlExemplos::CHAVE)
        ->emitente_cnpj->toBe('98765432000110')
        ->emitente_nome->toBe('DISTRIBUIDORA EXEMPLO LTDA')
        ->numero->toBe(1234)
        ->serie->toBe(1)
        ->valor_total->toBe(153490)
        ->cancelada->toBeFalse()
        ->completa->toBeFalse()
        ->and($cabecalho['emitida_em']->format('Y-m-d H:i'))->toBe('2026-12-01 10:30');
});

it('marca como cancelado o resumo com situação 3', function () {
    expect(NfeXml::cabecalho(NfeXmlExemplos::resumo(situacao: '3'))['cancelada'])->toBeTrue();
});

it('lê o cabeçalho do XML completo', function () {
    expect(NfeXml::cabecalho(NfeXmlExemplos::completa()))
        ->chave->toBe(NfeXmlExemplos::CHAVE)
        ->emitente_cnpj->toBe('98765432000110')
        ->numero->toBe(1234)
        ->valor_total->toBe(153490)
        ->completa->toBeTrue();
});

it('lê chave e tipo do evento', function () {
    expect(NfeXml::evento(NfeXmlExemplos::evento()))
        ->toBe(['chave' => NfeXmlExemplos::CHAVE, 'tipo' => '110111']);
});

it('identifica o tipo do documento pelo schema', function (string $schema, ?string $tipo) {
    expect(NfeXml::tipoPorSchema($schema))->toBe($tipo);
})->with([
    ['resNFe_v1.01.xsd', 'resumo'],
    ['procNFe_v4.00.xsd', 'nfe'],
    ['resEvento_v1.01.xsd', 'evento'],
    ['procEventoNFe_v1.00.xsd', 'evento'],
    ['resCTe_v1.00.xsd', null],
]);

it('rejeita XML inválido ou que não é NF-e', function (string $xml) {
    NfeXml::cabecalho($xml);
})->throws(InvalidArgumentException::class)->with(['', '<html>', '<cteProc/>']);

it('lê os itens com o custo total já com frete, IPI e ST e sem o desconto', function () {
    $itens = NfeXml::itens(NfeXmlExemplos::comItens([
        ['codigo' => 'A1', 'descricao' => 'Camiseta', 'gtin' => '7891234567890', 'unidade' => 'CX', 'quantidade' => '2.0000',
            'vProd' => '100.00', 'vDesc' => '10.00', 'vFrete' => '5.50', 'vIPI' => '4.50', 'vICMSST' => '3.00'],
        ['codigo' => 'B2', 'quantidade' => '1.0000', 'vProd' => '20.00'],
    ]));

    expect($itens)->toHaveCount(2)
        ->and($itens[0])->toBe([
            'numero' => 1,
            'codigo' => 'A1',
            'descricao' => 'Camiseta',
            'gtin' => '7891234567890',
            'unidade' => 'CX',
            'quantidade' => '2.0000',
            'custo_total' => 10000 - 1000 + 550 + 450 + 300,
        ])
        ->and($itens[1]['gtin'])->toBeNull()
        ->and($itens[1]['custo_total'])->toBe(2000);
});

it('não lê itens do resumo', function () {
    NfeXml::itens(NfeXmlExemplos::resumo());
})->throws(InvalidArgumentException::class);

it('lê o CNPJ do destinatário do XML completo', function () {
    expect(NfeXml::destinatario(NfeXmlExemplos::completa()))->toBe('12345678000195')
        ->and(NfeXml::destinatario(NfeXmlExemplos::resumo()))->toBeNull();
});
