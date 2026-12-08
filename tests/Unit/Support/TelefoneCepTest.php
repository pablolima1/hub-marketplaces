<?php

use App\Support\Cep;
use App\Support\Telefone;

it('formata telefones celular e fixo', function (string $input, string $expected) {
    expect(Telefone::format($input))->toBe($expected);
})->with([
    ['11912345678', '(11) 91234-5678'],
    ['1132345678', '(11) 3234-5678'],
    ['(11) 91234-5678', '(11) 91234-5678'],
    ['123', '123'],
]);

it('valida telefones', function (string $input, bool $valid) {
    expect(Telefone::isValid($input))->toBe($valid);
})->with([
    ['(11) 91234-5678', true],
    ['(21) 3234-5678', true],
    ['(11) 81234-5678', false],
    ['(01) 91234-5678', false],
    ['91234-5678', false],
]);

it('formata e valida CEP', function () {
    expect(Cep::format('01310100'))->toBe('01310-100')
        ->and(Cep::format('123'))->toBe('123')
        ->and(Cep::isValid('01310-100'))->toBeTrue()
        ->and(Cep::isValid('0131010'))->toBeFalse();
});
