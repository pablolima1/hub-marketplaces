<?php

use App\Data\ClienteFiltrosData;
use App\Data\ClienteFormData;
use App\Enums\ClienteStatus;
use App\Enums\Uf;
use App\Models\Cliente;
use App\Models\User;
use App\Services\ClienteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

function formData(array $overrides = []): ClienteFormData
{
    return ClienteFormData::from([
        'nome' => 'Empresa Exemplo LTDA',
        'cpf_cnpj' => '11222333000181',
        'telefone' => '1132345678',
        'email' => 'contato@exemplo.com.br',
        'cep' => '01310100',
        'logradouro' => 'Avenida Paulista',
        'numero' => '1000',
        'complemento' => null,
        'bairro' => 'Bela Vista',
        'cidade' => 'São Paulo',
        'uf' => 'SP',
        'status' => 'ativo',
        ...$overrides,
    ]);
}

beforeEach(function () {
    $this->service = app(ClienteService::class);
    $this->user = User::factory()->create();
});

it('cria um cliente vinculado ao usuário', function () {
    $cliente = $this->service->criar($this->user, formData());

    expect($cliente->exists)->toBeTrue()
        ->and($cliente->user_id)->toBe($this->user->id)
        ->and($cliente->uf)->toBe(Uf::SP)
        ->and($cliente->status)->toBe(ClienteStatus::Ativo);
});

it('atualiza um cliente', function () {
    $cliente = Cliente::factory()->for($this->user)->create();

    $this->service->atualizar($cliente, formData(['nome' => 'Outro Nome', 'status' => 'inativo']));

    expect($cliente->fresh())
        ->nome->toBe('Outro Nome')
        ->status->toBe(ClienteStatus::Inativo);
});

it('exclui um cliente', function () {
    $cliente = Cliente::factory()->for($this->user)->create();

    $this->service->excluir($cliente);

    expect(Cliente::query()->count())->toBe(0);
});

it('lista paginando com o tamanho padrão', function () {
    Cliente::factory()->count(ClienteFiltrosData::POR_PAGINA + 1)->for($this->user)->create();

    $resultado = $this->service->listar($this->user, new ClienteFiltrosData);

    expect($resultado->count())->toBe(ClienteFiltrosData::POR_PAGINA)
        ->and($resultado->lastPage())->toBe(2);
});
