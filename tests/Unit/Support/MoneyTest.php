<?php

use App\Support\Money;

it('formata centavos em BRL', function (?int $cents, string $expected) {
    expect(Money::format($cents))->toBe($expected);
})->with([
    [123456, 'R$ 1.234,56'],
    [5, 'R$ 0,05'],
    [0, 'R$ 0,00'],
    [null, 'R$ 0,00'],
    [-1050, '-R$ 10,50'],
    [123456789, 'R$ 1.234.567,89'],
]);

it('formata sem símbolo', function () {
    expect(Money::format(123456, withSymbol: false))->toBe('1.234,56');
});

it('converte entradas em centavos', function (string|int|float|null $input, ?int $expected) {
    expect(Money::toCents($input))->toBe($expected);
})->with([
    ['R$ 1.234,56', 123456],
    ['1.234,56', 123456],
    ['1234,5', 123450],
    ['1234.56', 123456],
    ['1.234', 123400],
    ['1.234.567', 123456700],
    ['0,99', 99],
    [12.5, 1250],
    [10, 1000],
    ['', null],
    [null, null],
    ['abc', null],
]);
