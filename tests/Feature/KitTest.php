<?php

use App\Models\Deposito;
use App\Models\Estoque;
use App\Models\Produto;
use App\Models\Sku;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  list<array{sku_id: int, quantidade: int}>  $componentes
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function dadosKit(array $componentes, array $overrides = []): array
{
    return [
        'nome' => 'Kit 3 camisetas',
        'descricao' => null,
        'codigo' => 'KIT-3CAM',
        'gtin' => null,
        'preco_referencia' => 14990,
        'peso_gramas' => 800,
        'altura_cm' => '5',
        'largura_cm' => '30,5',
        'comprimento_cm' => '40',
        'ativo' => true,
        'componentes' => $componentes,
        ...$overrides,
    ];
}

/**
 * Kit pronto com dois componentes, para os testes de listagem, edição e exclusão.
 *
 * @return array{0: Sku, 1: Sku, 2: Sku} [kit, camiseta (2 por kit), meia (3 por kit)]
 */
function kitComComponentes(): array
{
    $camiseta = Sku::factory()->create(['codigo' => 'CAM-01', 'custo_medio' => 1500]);
    $meia = Sku::factory()->create(['codigo' => 'MEIA-01', 'custo_medio' => 400]);
    $kit = Sku::factory()->kit()->for(Produto::factory()->state(['nome' => 'Kit verão']))->create(['codigo' => 'KIT-VERAO']);
    $kit->componentes()->attach([
        $camiseta->id => ['quantidade' => 2],
        $meia->id => ['quantidade' => 3],
    ]);

    return [$kit, $camiseta, $meia];
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->deposito = Deposito::query()->where('padrao', true)->sole();
});

describe('acesso', function () {
    it('redireciona visitantes para o login', function (string $method, string $uri) {
        [$kit] = kitComComponentes();

        $this->{$method}(str_replace('{id}', (string) $kit->id, $uri))
            ->assertRedirect(route('login'));
    })->with([
        ['get', '/kits'],
        ['get', '/kits/create'],
        ['post', '/kits'],
        ['get', '/kits/{id}/edit'],
        ['put', '/kits/{id}'],
        ['delete', '/kits/{id}'],
        ['get', '/skus/busca?busca=abc'],
    ]);

    it('não abre SKU simples como kit', function () {
        $sku = Sku::factory()->create();

        $this->actingAs($this->user)->get(route('kits.edit', $sku->id))->assertNotFound();
        $this->actingAs($this->user)->delete(route('kits.destroy', $sku->id))->assertNotFound();

        expect($sku->fresh())->not->toBeNull();
    });
});

describe('listagem', function () {
    it('lista os kits com composição, custo e quantos dá para montar', function () {
        [$kit, $camiseta, $meia] = kitComComponentes();
        Estoque::factory()->for($camiseta)->for($this->deposito)->create(['quantidade_fisica' => 9]);
        Estoque::factory()->for($meia)->for($this->deposito)->create(['quantidade_fisica' => 10, 'quantidade_reservada' => 1]);

        $this->actingAs($this->user)
            ->get(route('kits.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('kits/index')
                ->has('kits.data', 1)
                ->where('kits.data.0.id', $kit->id)
                ->where('kits.data.0.nome', 'Kit verão')
                ->where('kits.data.0.composicao', '2× CAM-01 + 3× MEIA-01')
                ->where('kits.data.0.custo', 2 * 1500 + 3 * 400)
                // camiseta: 9 ÷ 2 = 4; meia: 9 ÷ 3 = 3
                ->where('kits.data.0.disponivel', 3)
            );
    });

    it('busca pelo nome, código do kit ou código de um componente', function (string $busca) {
        [$kit] = kitComComponentes();
        Sku::factory()->kit()->create(['codigo' => 'KIT-OUTRO']);

        $this->actingAs($this->user)
            ->get(route('kits.index', ['busca' => $busca]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('kits.data', 1)
                ->where('kits.data.0.id', $kit->id)
            );
    })->with(['verão', 'KIT-VER', 'MEIA-01']);

    it('não mostra os kits na listagem de produtos', function () {
        [, $camiseta] = kitComComponentes();

        $this->actingAs($this->user)
            ->get(route('produtos.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('produtos.data', 2)
                ->where('produtos.data', fn ($produtos) => collect($produtos)->pluck('nome')->doesntContain('Kit verão'))
            );
    });
});

describe('busca de componentes', function () {
    it('retorna só SKUs simples, com descrição e disponível', function () {
        $produto = Produto::factory()->create(['nome' => 'Camiseta básica']);
        $sku = Sku::factory()->for($produto)->create(['codigo' => 'CAM-AZ-M', 'nome_variacao' => 'Azul / M']);
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 7]);
        Sku::factory()->kit()->create(['codigo' => 'CAM-KIT']);

        $this->actingAs($this->user)
            ->getJson(route('skus.busca', ['busca' => 'cam']))
            ->assertOk()
            ->assertExactJson([[
                'id' => $sku->id,
                'codigo' => 'CAM-AZ-M',
                'descricao' => 'Camiseta básica · Azul / M',
                'custo_medio' => $sku->custo_medio,
                'disponivel' => 7,
                'ativo' => true,
            ]]);
    });

    it('exige pelo menos 2 caracteres', function () {
        $this->actingAs($this->user)
            ->getJson(route('skus.busca', ['busca' => 'a']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('busca');
    });
});

describe('cadastro', function () {
    it('cria o kit como produto com um SKU-kit e os componentes', function () {
        $camiseta = Sku::factory()->create();
        $meia = Sku::factory()->create();

        $this->actingAs($this->user)
            ->post(route('kits.store'), dadosKit([
                ['sku_id' => $camiseta->id, 'quantidade' => 2],
                ['sku_id' => $meia->id, 'quantidade' => 1],
            ], ['codigo' => ' KIT-3CAM ']))
            ->assertRedirect(route('kits.index'))
            ->assertInertiaFlash('toast.message', 'Kit cadastrado.');

        $kit = Sku::query()->where('kit', true)->sole();

        expect($kit)
            ->codigo->toBe('KIT-3CAM')
            ->custo_medio->toBe(0)
            ->largura_cm->toBe('30.50')
            ->and($kit->produto)
            ->nome->toBe('Kit 3 camisetas')
            ->and($kit->produto->skus)->toHaveCount(1)
            ->and($kit->componentes()->pluck('kit_componentes.quantidade', 'skus.id')->all())
            ->toBe([$camiseta->id => 2, $meia->id => 1]);
    });

    it('valida o kit e os componentes', function (Closure $dados, string $campo) {
        $sku = Sku::factory()->create(['codigo' => 'JA-EXISTE']);
        $outroKit = Sku::factory()->kit()->create();

        $this->actingAs($this->user)
            ->post(route('kits.store'), $dados($sku, $outroKit))
            ->assertSessionHasErrors($campo);

        expect(Sku::query()->where('kit', true)->count())->toBe(1);
    })->with([
        'sem componentes' => [fn (Sku $sku) => dadosKit([]), 'componentes'],
        'código já usado' => [fn (Sku $sku) => dadosKit([['sku_id' => $sku->id, 'quantidade' => 1]], ['codigo' => 'JA-EXISTE']), 'codigo'],
        'componente repetido' => [fn (Sku $sku) => dadosKit([['sku_id' => $sku->id, 'quantidade' => 1], ['sku_id' => $sku->id, 'quantidade' => 2]]), 'componentes.1.sku_id'],
        'kit como componente' => [fn (Sku $sku, Sku $kit) => dadosKit([['sku_id' => $kit->id, 'quantidade' => 1]]), 'componentes.0.sku_id'],
        'componente inexistente' => [fn (Sku $sku) => dadosKit([['sku_id' => 999999, 'quantidade' => 1]]), 'componentes.0.sku_id'],
        'quantidade zero' => [fn (Sku $sku) => dadosKit([['sku_id' => $sku->id, 'quantidade' => 0]]), 'componentes.0.quantidade'],
        'GTIN inválido' => [fn (Sku $sku) => dadosKit([['sku_id' => $sku->id, 'quantidade' => 1]], ['gtin' => '123']), 'gtin'],
    ]);
});

describe('edição', function () {
    it('mostra o kit com os componentes', function () {
        [$kit, $camiseta] = kitComComponentes();
        Estoque::factory()->for($camiseta)->for($this->deposito)->create(['quantidade_fisica' => 5]);

        $this->actingAs($this->user)
            ->get(route('kits.edit', $kit))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('kits/edit')
                ->where('kit.nome', 'Kit verão')
                ->has('kit.componentes', 2)
                ->where('kit.componentes.0.sku.codigo', 'CAM-01')
                ->where('kit.componentes.0.sku.disponivel', 5)
                ->where('kit.componentes.0.quantidade', 2)
            );
    });

    it('atualiza os dados e substitui os componentes', function () {
        [$kit, $camiseta] = kitComComponentes();
        $bone = Sku::factory()->create();

        $this->actingAs($this->user)
            ->put(route('kits.update', $kit), dadosKit([
                ['sku_id' => $camiseta->id, 'quantidade' => 3],
                ['sku_id' => $bone->id, 'quantidade' => 1],
            ], ['nome' => 'Kit inverno', 'codigo' => 'KIT-VERAO', 'ativo' => false]))
            ->assertRedirect(route('kits.index'));

        $kit->refresh();

        expect($kit->produto->nome)->toBe('Kit inverno')
            ->and($kit->produto->ativo)->toBeFalse()
            ->and($kit->ativo)->toBeFalse()
            ->and($kit->componentes()->pluck('kit_componentes.quantidade', 'skus.id')->all())
            ->toBe([$camiseta->id => 3, $bone->id => 1]);
    });
});

describe('exclusão', function () {
    it('exclui o kit e o produto dele sem tocar nos componentes', function () {
        [$kit, $camiseta, $meia] = kitComComponentes();

        $this->actingAs($this->user)
            ->from(route('kits.index'))
            ->delete(route('kits.destroy', $kit))
            ->assertRedirect(route('kits.index'))
            ->assertInertiaFlash('toast.message', 'Kit excluído.');

        expect($kit->fresh())->toBeNull()
            ->and(Produto::query()->whereKey($kit->produto_id)->exists())->toBeFalse()
            ->and($camiseta->fresh())->not->toBeNull()
            ->and($meia->fresh())->not->toBeNull();
    });

    it('mantém o produto quando ele tem outros SKUs', function () {
        [$kit] = kitComComponentes();
        Sku::factory()->for($kit->produto)->create();

        $this->actingAs($this->user)->delete(route('kits.destroy', $kit));

        expect($kit->fresh())->toBeNull()
            ->and(Produto::query()->whereKey($kit->produto_id)->exists())->toBeTrue();
    });
});
