<?php

use App\Support\Documento;

describe('CPF', function () {
    it('aceita CPFs válidos com e sem máscara', function (string $cpf) {
        expect(Documento::isCpf($cpf))->toBeTrue();
    })->with(['529.982.247-25', '52998224725', '111.444.777-35', '  390.533.447-05 ']);

    it('rejeita CPFs inválidos', function (?string $cpf) {
        expect(Documento::isCpf($cpf))->toBeFalse();
    })->with([
        'dígito verificador errado' => '529.982.247-24',
        'todos iguais' => '111.111.111-11',
        'curto' => '5299822472',
        'longo' => '529982247251',
        'com letras' => '52998224A25',
        'vazio' => '',
        'nulo' => null,
    ]);

    it('formata CPF', function () {
        expect(Documento::formatCpf('52998224725'))->toBe('529.982.247-25')
            ->and(Documento::format('52998224725'))->toBe('529.982.247-25');
    });
});

describe('CNPJ', function () {
    it('aceita CNPJs numéricos válidos com e sem máscara', function (string $cnpj) {
        expect(Documento::isCnpj($cnpj))->toBeTrue();
    })->with(['11.222.333/0001-81', '11222333000181', '45.723.174/0001-10']);

    it('aceita CNPJs alfanuméricos válidos (IN RFB 2.229/2024)', function (string $cnpj) {
        expect(Documento::isCnpj($cnpj))->toBeTrue();
    })->with(['12.ABC.345/01DE-35', '12ABC34501DE35', '12.abc.345/01de-35']);

    it('rejeita CNPJs inválidos', function (?string $cnpj) {
        expect(Documento::isCnpj($cnpj))->toBeFalse();
    })->with([
        'dígito verificador errado' => '11.222.333/0001-82',
        'alfanumérico com DV errado' => '12.ABC.345/01DE-36',
        'letra no DV' => '12.ABC.345/01DE-3A',
        'todos iguais' => '00.000.000/0000-00',
        'curto' => '1122233300018',
        'vazio' => '',
        'nulo' => null,
    ]);

    it('formata CNPJ numérico e alfanumérico', function () {
        expect(Documento::formatCnpj('11222333000181'))->toBe('11.222.333/0001-81')
            ->and(Documento::format('12abc34501de35'))->toBe('12.ABC.345/01DE-35');
    });
});

it('isCpfOrCnpj aceita ambos', function () {
    expect(Documento::isCpfOrCnpj('529.982.247-25'))->toBeTrue()
        ->and(Documento::isCpfOrCnpj('11.222.333/0001-81'))->toBeTrue()
        ->and(Documento::isCpfOrCnpj('123'))->toBeFalse();
});

it('limpa máscara mantendo letras maiúsculas', function () {
    expect(Documento::clean(' 12.abc.345/01de-35 '))->toBe('12ABC34501DE35');
});

it('devolve o valor original quando o tamanho não é de CPF nem CNPJ', function () {
    expect(Documento::format('123'))->toBe('123');
});
