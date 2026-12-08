<?php

use App\Rules\Cep;
use App\Rules\Cnpj;
use App\Rules\Cpf;
use App\Rules\CpfCnpj;
use App\Rules\Telefone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

pest()->extend(TestCase::class);

function validar(ValidationRule $rule, mixed $value): Illuminate\Validation\Validator
{
    return Validator::make(['documento' => $value], ['documento' => [$rule]]);
}

it('Cpf aceita CPF válido e rejeita inválido com mensagem em português', function () {
    expect(validar(new Cpf, '529.982.247-25')->passes())->toBeTrue();

    $validator = validar(new Cpf, '111.111.111-11');

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('documento'))->toBe('O campo documento deve ser um CPF válido.');
});

it('Cpf rejeita CNPJ', function () {
    expect(validar(new Cpf, '11.222.333/0001-81')->fails())->toBeTrue();
});

it('Cnpj aceita CNPJ numérico e alfanumérico', function (string $cnpj) {
    expect(validar(new Cnpj, $cnpj)->passes())->toBeTrue();
})->with(['11.222.333/0001-81', '12.ABC.345/01DE-35']);

it('Cnpj rejeita CPF e valores inválidos', function (mixed $value) {
    expect(validar(new Cnpj, $value)->fails())->toBeTrue();
})->with(['529.982.247-25', '11.222.333/0001-80', 12345678000195, ['array']]);

it('CpfCnpj aceita os dois tipos', function (string $value) {
    expect(validar(new CpfCnpj, $value)->passes())->toBeTrue();
})->with(['529.982.247-25', '11.222.333/0001-81', '12.ABC.345/01DE-35']);

it('CpfCnpj rejeita valores inválidos', function () {
    $validator = validar(new CpfCnpj, '123.456.789-00');

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('documento'))->toBe('O campo documento deve ser um CPF ou CNPJ válido.');
});

it('Telefone e Cep validam formatos brasileiros', function () {
    expect(validar(new Telefone, '(11) 91234-5678')->passes())->toBeTrue()
        ->and(validar(new Telefone, '1234')->fails())->toBeTrue()
        ->and(validar(new Cep, '01310-100')->passes())->toBeTrue()
        ->and(validar(new Cep, '0131')->fails())->toBeTrue();
});
