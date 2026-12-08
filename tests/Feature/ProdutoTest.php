<?php

use App\Models\Estoque;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\Sku;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function dadosSku(array $overrides = []): array
{
    return [
        'id' => null,
        'codigo' => 'CAM-AZ-M',
        'nome_variacao' => 'Azul / M',
        'gtin' => '789.1234.56789-0',
        'preco_referencia' => 5990,
        'estoque_minimo' => 5,
        'peso_gramas' => 250,
        'altura_cm' => '2,5',
        'largura_cm' => '30',
        'comprimento_cm' => '40.25',
        'ativo' => true,
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function dadosProduto(array $overrides = []): array
{
    return [
        'nome' => 'Camiseta básica',
        'marca' => 'Marca X',
        'descricao' => '  ',
        'ativo' => true,
        'skus' => [dadosSku()],
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->user = User::factory()->create();
});

describe('acesso', function () {
    it('redireciona visitantes para o login', function (string $method, string $uri) {
        $produto = Produto::factory()->create();

        $this->{$method}(str_replace('{id}', (string) $produto->id, $uri))
            ->assertRedirect(route('login'));
    })->with([
        ['get', '/produtos'],
        ['get', '/produtos/create'],
        ['post', '/produtos'],
        ['get', '/produtos/{id}/edit'],
        ['put', '/produtos/{id}'],
        ['delete', '/produtos/{id}'],
    ]);
});

describe('listagem', function () {
    it('lista os produtos paginados com variações e estoque somado', function () {
        Produto::factory()->count(16)->create();
        $produto = Produto::factory()->create(['nome' => 'AAA Primeiro']);
        $skus = Sku::factory()->count(2)->for($produto)->create();
        Estoque::factory()->for($skus[0])->create(['quantidade_fisica' => 7]);
        Estoque::factory()->for($skus[1])->create(['quantidade_fisica' => 3]);

        $this->actingAs($this->user)
            ->get(route('produtos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('produtos/index')
                ->has('produtos.data', 15)
                ->where('produtos.meta.total', 17)
                ->where('produtos.data.0.nome', 'AAA Primeiro')
                ->where('produtos.data.0.skus_count', 2)
                ->where('produtos.data.0.estoque_total', 10)
                ->where('produtos.data.0.codigos', "{$skus[0]->codigo}, {$skus[1]->codigo}")
                ->has('statusOptions', 2)
            );
    });

    it('busca por nome e por código ou GTIN do SKU', function (string $busca) {
        $camiseta = Produto::factory()->create(['nome' => 'Camiseta', 'marca' => null]);
        Sku::factory()->for($camiseta)->create(['codigo' => 'CAM-001', 'gtin' => '7891234567890']);
        $meia = Produto::factory()->create(['nome' => 'Meia', 'marca' => null]);
        Sku::factory()->for($meia)->create(['codigo' => 'MEI-001', 'gtin' => null]);

        $this->actingAs($this->user)
            ->get(route('produtos.index', ['busca' => $busca]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('produtos.data', 1)
                ->where('produtos.data.0.id', $camiseta->id)
            );
    })->with(['camis', 'CAM-0', '78912345']);

    it('filtra por status', function () {
        Produto::factory()->create();
        $inativo = Produto::factory()->inativo()->create();

        $this->actingAs($this->user)
            ->get(route('produtos.index', ['status' => 'inativo']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('produtos.data', 1)
                ->where('produtos.data.0.id', $inativo->id)
                ->where('filtros.status', 'inativo')
            );
    });

    it('rejeita ordenação inválida', function () {
        $this->actingAs($this->user)
            ->get(route('produtos.index', ['ordenar' => 'senha']))
            ->assertSessionHasErrors('ordenar');
    });
});

describe('cadastro', function () {
    it('cria o produto com as variações normalizadas', function () {
        $this->actingAs($this->user)
            ->post(route('produtos.store'), dadosProduto([
                'skus' => [
                    dadosSku(['codigo' => '  CAM-AZ-M ']),
                    dadosSku(['codigo' => 'CAM-AZ-G', 'gtin' => '', 'altura_cm' => '']),
                ],
            ]))
            ->assertRedirect(route('produtos.index'))
            ->assertInertiaFlash('toast.message', 'Produto cadastrado.');

        $produto = Produto::query()->sole();
        $skus = $produto->skus()->orderBy('id')->get();

        expect($produto)
            ->nome->toBe('Camiseta básica')
            ->descricao->toBeNull()
            ->and($skus)->toHaveCount(2)
            ->and($skus[0])
            ->codigo->toBe('CAM-AZ-M')
            ->gtin->toBe('7891234567890')
            ->preco_referencia->toBe(5990)
            ->altura_cm->toBe('2.50')
            ->comprimento_cm->toBe('40.25')
            ->kit->toBeFalse()
            ->and($skus[1])
            ->gtin->toBeNull()
            ->altura_cm->toBeNull();
    });

    it('valida os dados do produto e das variações', function (array $dados, string $campo) {
        Sku::factory()->create(['codigo' => 'JA-EXISTE']);

        $this->actingAs($this->user)
            ->post(route('produtos.store'), dadosProduto($dados))
            ->assertSessionHasErrors($campo);

        expect(Produto::query()->count())->toBe(1);
    })->with([
        'sem nome' => [['nome' => ''], 'nome'],
        'sem variações' => [['skus' => []], 'skus'],
        'código vazio' => [['skus' => [dadosSku(['codigo' => ''])]], 'skus.0.codigo'],
        'código já usado' => [['skus' => [dadosSku(['codigo' => 'JA-EXISTE'])]], 'skus.0.codigo'],
        'código repetido no formulário' => [['skus' => [dadosSku(['codigo' => 'ABC']), dadosSku(['codigo' => 'abc'])]], 'skus.1.codigo'],
        'GTIN com tamanho inválido' => [['skus' => [dadosSku(['gtin' => '123456789'])]], 'skus.0.gtin'],
        'preço negativo' => [['skus' => [dadosSku(['preco_referencia' => -1])]], 'skus.0.preco_referencia'],
        'dimensão não numérica' => [['skus' => [dadosSku(['largura_cm' => 'abc'])]], 'skus.0.largura_cm'],
        'id em cadastro novo' => [['skus' => [dadosSku(['id' => 1])]], 'skus.0.id'],
    ]);
});

describe('edição', function () {
    it('mostra o produto com as variações simples, estoque e histórico', function () {
        $produto = Produto::factory()->create();
        $sku = Sku::factory()->for($produto)->create();
        Sku::factory()->kit()->for($produto)->create();
        Estoque::factory()->for($sku)->create(['quantidade_fisica' => 4]);
        MovimentacaoEstoque::factory()->for($sku)->create();

        $this->actingAs($this->user)
            ->get(route('produtos.edit', $produto))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('produtos/edit')
                ->has('produto.skus', 1)
                ->where('produto.skus.0.id', $sku->id)
                ->where('produto.skus.0.estoque_total', 4)
                ->where('produto.skus.0.tem_movimentacoes', true)
            );
    });

    it('altera, cria e remove variações sem mexer nos kits', function () {
        $produto = Produto::factory()->create();
        $mantido = Sku::factory()->for($produto)->create(['codigo' => 'MANTIDO']);
        $removido = Sku::factory()->for($produto)->create(['codigo' => 'REMOVIDO']);
        $kit = Sku::factory()->kit()->for($produto)->create();

        $this->actingAs($this->user)
            ->put(route('produtos.update', $produto), dadosProduto([
                'nome' => 'Novo nome',
                'skus' => [
                    dadosSku(['id' => $mantido->id, 'codigo' => 'MANTIDO', 'nome_variacao' => 'Alterado']),
                    dadosSku(['codigo' => 'REMOVIDO']),
                ],
            ]))
            ->assertRedirect(route('produtos.index'));

        expect($produto->fresh()->nome)->toBe('Novo nome')
            ->and($mantido->fresh()->nome_variacao)->toBe('Alterado')
            ->and($removido->fresh())->toBeNull()
            ->and($kit->fresh())->not->toBeNull()
            ->and($produto->skus()->where('codigo', 'REMOVIDO')->whereKeyNot($removido->id)->exists())->toBeTrue();
    });

    it('não remove variação com movimentação de estoque ou que faz parte de kit', function (Closure $emUso) {
        $produto = Produto::factory()->create();
        $mantido = Sku::factory()->for($produto)->create();
        $emUsoSku = Sku::factory()->for($produto)->create(['codigo' => 'EM-USO']);
        $emUso($emUsoSku);

        $this->actingAs($this->user)
            ->put(route('produtos.update', $produto), dadosProduto([
                'nome' => 'Não deve salvar',
                'skus' => [dadosSku(['id' => $mantido->id, 'codigo' => $mantido->codigo])],
            ]))
            ->assertSessionHasErrors(['skus' => 'O SKU EM-USO já tem movimentação de estoque ou faz parte de um kit e não pode ser removido. Inative-o.']);

        expect($emUsoSku->fresh())->not->toBeNull()
            ->and($produto->fresh()->nome)->not->toBe('Não deve salvar');
    })->with([
        'com movimentação' => [fn (Sku $sku) => MovimentacaoEstoque::factory()->for($sku)->create()],
        'componente de kit' => [fn (Sku $sku) => Sku::factory()->kit()->create()->componentes()->attach($sku->id, ['quantidade' => 1])],
    ]);

    it('não aceita variação de outro produto nem kit', function (Closure $sku) {
        $produto = Produto::factory()->create();
        $alvo = $sku($produto);

        $this->actingAs($this->user)
            ->put(route('produtos.update', $produto), dadosProduto([
                'skus' => [dadosSku(['id' => $alvo->id, 'codigo' => 'QUALQUER'])],
            ]))
            ->assertSessionHasErrors('skus.0.id');
    })->with([
        'de outro produto' => [fn (Produto $produto) => Sku::factory()->create()],
        'kit do produto' => [fn (Produto $produto) => Sku::factory()->kit()->for($produto)->create()],
    ]);

    it('permite manter o próprio código ao editar', function () {
        $produto = Produto::factory()->create();
        $sku = Sku::factory()->for($produto)->create(['codigo' => 'MESMO']);

        $this->actingAs($this->user)
            ->put(route('produtos.update', $produto), dadosProduto([
                'skus' => [dadosSku(['id' => $sku->id, 'codigo' => 'MESMO'])],
            ]))
            ->assertSessionHasNoErrors();
    });
});

describe('exclusão', function () {
    it('exclui o produto e as variações', function () {
        $produto = Produto::factory()->create();
        $sku = Sku::factory()->for($produto)->create();

        $this->actingAs($this->user)
            ->from(route('produtos.index'))
            ->delete(route('produtos.destroy', $produto))
            ->assertRedirect(route('produtos.index'))
            ->assertInertiaFlash('toast.message', 'Produto excluído.');

        expect($produto->fresh())->toBeNull()
            ->and($sku->fresh())->toBeNull();
    });

    it('não exclui produto com variação em uso', function () {
        $produto = Produto::factory()->create();
        $sku = Sku::factory()->for($produto)->create(['codigo' => 'COM-HISTORICO']);
        MovimentacaoEstoque::factory()->for($sku)->create();

        $this->actingAs($this->user)
            ->from(route('produtos.index'))
            ->delete(route('produtos.destroy', $produto))
            ->assertSessionHasErrors(['produto' => 'O produto tem SKU com movimentação de estoque ou em kit (COM-HISTORICO) e não pode ser excluído. Inative-o.']);

        expect($produto->fresh())->not->toBeNull();
    });
});
