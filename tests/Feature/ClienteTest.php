<?php

use App\Enums\ClienteStatus;
use App\Models\Cliente;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, string>
 */
function dadosCliente(array $overrides = []): array
{
    return [
        'nome' => 'Maria da Silva',
        'cpf_cnpj' => '529.982.247-25',
        'telefone' => '(11) 91234-5678',
        'email' => 'MARIA@EXEMPLO.COM.BR',
        'cep' => '01310-100',
        'logradouro' => 'Avenida Paulista',
        'numero' => '1000',
        'complemento' => '',
        'bairro' => 'Bela Vista',
        'cidade' => 'São Paulo',
        'uf' => 'SP',
        'status' => 'ativo',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->user = User::factory()->create();
});

describe('acesso', function () {
    it('redireciona visitantes para o login', function (string $method, string $uri) {
        $cliente = Cliente::factory()->create();

        $this->{$method}(str_replace('{id}', (string) $cliente->id, $uri))
            ->assertRedirect(route('login'));
    })->with([
        ['get', '/clientes'],
        ['get', '/clientes/create'],
        ['post', '/clientes'],
        ['get', '/clientes/{id}/edit'],
        ['put', '/clientes/{id}'],
        ['delete', '/clientes/{id}'],
    ]);

    it('impede editar, atualizar e excluir clientes de outro usuário', function () {
        $alheio = Cliente::factory()->create();

        $this->actingAs($this->user)->get(route('clientes.edit', $alheio))->assertForbidden();
        $this->actingAs($this->user)->put(route('clientes.update', $alheio), dadosCliente())->assertForbidden();
        $this->actingAs($this->user)->delete(route('clientes.destroy', $alheio))->assertForbidden();

        expect($alheio->fresh())->not->toBeNull();
    });
});

describe('listagem', function () {
    it('lista apenas os clientes do usuário, paginados', function () {
        Cliente::factory()->count(20)->for($this->user)->create();
        Cliente::factory()->count(3)->create();

        $this->actingAs($this->user)
            ->get(route('clientes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clientes/index')
                ->has('clientes.data', 15)
                ->where('clientes.meta.total', 20)
                ->where('filtros.ordenar', 'nome')
                ->has('statusOptions', 2)
            );
    });

    it('busca por nome e por CPF com máscara', function () {
        Cliente::factory()->for($this->user)->create(['nome' => 'Ana Souza', 'cpf_cnpj' => '52998224725']);
        Cliente::factory()->for($this->user)->create(['nome' => 'Bruno Lima', 'cpf_cnpj' => '11144477735']);

        $this->actingAs($this->user)
            ->get(route('clientes.index', ['busca' => 'souza']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('clientes.data', 1)
                ->where('clientes.data.0.nome', 'Ana Souza'));

        $this->actingAs($this->user)
            ->get(route('clientes.index', ['busca' => '111.444']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('clientes.data', 1)
                ->where('clientes.data.0.nome', 'Bruno Lima'));
    });

    it('filtra por status e ordena preservando a query string na paginação', function () {
        Cliente::factory()->count(16)->for($this->user)->ativo()->create();
        Cliente::factory()->for($this->user)->inativo()->create(['nome' => 'Zélia Inativa']);

        $this->actingAs($this->user)
            ->get(route('clientes.index', ['status' => 'inativo']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('clientes.data', 1)
                ->where('clientes.data.0.status', 'inativo')
                ->where('filtros.status', 'inativo'));

        $this->actingAs($this->user)
            ->get(route('clientes.index', ['status' => 'ativo', 'ordenar' => 'created_at', 'direcao' => 'desc']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filtros.direcao', 'desc')
                ->where('clientes.meta.next_page_url', fn (string $url) => str_contains($url, 'status=ativo')
                    && str_contains($url, 'ordenar=created_at')
                    && str_contains($url, 'direcao=desc')));
    });

    it('rejeita parâmetros de ordenação inválidos', function () {
        $this->actingAs($this->user)
            ->get(route('clientes.index', ['ordenar' => 'senha']))
            ->assertSessionHasErrors('ordenar');
    });
});

describe('cadastro', function () {
    it('exibe o formulário', function () {
        $this->actingAs($this->user)
            ->get(route('clientes.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('clientes/create'));
    });

    it('cria um cliente removendo as máscaras', function () {
        $this->actingAs($this->user)
            ->post(route('clientes.store'), dadosCliente())
            ->assertRedirect(route('clientes.index'))
            ->assertSessionHasNoErrors();

        $cliente = Cliente::query()->sole();

        expect($cliente->user_id)->toBe($this->user->id)
            ->and($cliente->cpf_cnpj)->toBe('52998224725')
            ->and($cliente->telefone)->toBe('11912345678')
            ->and($cliente->cep)->toBe('01310100')
            ->and($cliente->email)->toBe('maria@exemplo.com.br')
            ->and($cliente->complemento)->toBeNull()
            ->and($cliente->status)->toBe(ClienteStatus::Ativo);
    });

    it('aceita CNPJ alfanumérico', function () {
        $this->actingAs($this->user)
            ->post(route('clientes.store'), dadosCliente(['cpf_cnpj' => '12.abc.345/01de-35']))
            ->assertSessionHasNoErrors();

        expect(Cliente::query()->sole()->cpf_cnpj)->toBe('12ABC34501DE35');
    });

    it('valida os campos com mensagens em português', function () {
        $this->actingAs($this->user)
            ->post(route('clientes.store'), dadosCliente([
                'nome' => '',
                'cpf_cnpj' => '123.456.789-00',
                'telefone' => '1234',
                'cep' => '123',
                'uf' => 'XX',
                'status' => 'qualquer',
            ]))
            ->assertSessionHasErrors([
                'nome' => 'O campo nome é obrigatório.',
                'cpf_cnpj' => 'O campo CPF/CNPJ deve ser um CPF ou CNPJ válido.',
                'telefone' => 'O campo telefone deve ser um telefone válido com DDD.',
                'cep' => 'O campo CEP deve ser um CEP válido.',
                'uf',
                'status',
            ]);

        expect(Cliente::query()->count())->toBe(0);
    });

    it('não permite CPF/CNPJ duplicado para o mesmo usuário, mas permite para outro', function () {
        Cliente::factory()->for($this->user)->create(['cpf_cnpj' => '52998224725']);
        Cliente::factory()->create(['cpf_cnpj' => '11144477735']);

        $this->actingAs($this->user)
            ->post(route('clientes.store'), dadosCliente(['cpf_cnpj' => '529.982.247-25']))
            ->assertSessionHasErrors('cpf_cnpj');

        $this->actingAs($this->user)
            ->post(route('clientes.store'), dadosCliente(['cpf_cnpj' => '111.444.777-35']))
            ->assertSessionHasNoErrors();
    });
});

describe('edição e exclusão', function () {
    it('exibe o formulário de edição com os dados do cliente', function () {
        $cliente = Cliente::factory()->for($this->user)->create();

        $this->actingAs($this->user)
            ->get(route('clientes.edit', $cliente))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clientes/edit')
                ->where('cliente.id', $cliente->id)
                ->where('cliente.cpf_cnpj', $cliente->cpf_cnpj));
    });

    it('atualiza o cliente mantendo o próprio CPF/CNPJ', function () {
        $cliente = Cliente::factory()->for($this->user)->create(['cpf_cnpj' => '52998224725']);

        $this->actingAs($this->user)
            ->put(route('clientes.update', $cliente), dadosCliente(['nome' => 'Nome Novo', 'status' => 'inativo']))
            ->assertRedirect(route('clientes.index'))
            ->assertSessionHasNoErrors();

        expect($cliente->fresh())
            ->nome->toBe('Nome Novo')
            ->status->toBe(ClienteStatus::Inativo);
    });

    it('exclui o cliente', function () {
        $cliente = Cliente::factory()->for($this->user)->create();

        $this->actingAs($this->user)
            ->from(route('clientes.index'))
            ->delete(route('clientes.destroy', $cliente))
            ->assertRedirect(route('clientes.index'));

        expect($cliente->fresh())->toBeNull();
    });
});
