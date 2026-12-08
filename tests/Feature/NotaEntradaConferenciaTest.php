<?php

use App\Enums\CompraStatus;
use App\Enums\MovimentacaoEstoqueTipo;
use App\Enums\NotaEntradaSituacao;
use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\Estoque;
use App\Models\Fornecedor;
use App\Models\FornecedorProduto;
use App\Models\MovimentacaoEstoque;
use App\Models\NotaEntrada;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fakes\NfeXmlExemplos;

beforeEach(function () {
    $this->user = User::factory()->create();
});

/**
 * Nota "a conferir" com dois itens: 2 CX de camiseta (R$ 100 + R$ 20 de IPI) e 3 UN de meia (R$ 30).
 */
function notaParaConferir(): NotaEntrada
{
    return NotaEntrada::factory()->create([
        'chave' => NfeXmlExemplos::CHAVE,
        'emitente_cnpj' => '98765432000110',
        'emitente_nome' => 'DISTRIBUIDORA EXEMPLO LTDA',
        'numero' => 1234,
        'valor_total' => 15000,
        'xml' => NfeXmlExemplos::comItens([
            ['codigo' => 'CAM-CX', 'descricao' => 'Camiseta caixa c/ 12', 'unidade' => 'CX', 'quantidade' => '2.0000', 'vProd' => '100.00', 'vIPI' => '20.00'],
            ['codigo' => 'MEIA', 'descricao' => 'Meia', 'gtin' => '7890000000017', 'quantidade' => '3.0000', 'vProd' => '30.00'],
        ]),
    ]);
}

/**
 * @param  array<int, array{numero: int, sku_id: int|null, fator: int, ignorar: bool}>  $itens
 */
function receber(NotaEntrada $nota, array $itens): TestResponse
{
    return test()->actingAs(test()->user)->post(route('notas-entrada.receber', $nota), ['itens' => $itens]);
}

it('exige login', function (string $method, string $sufixo) {
    $nota = notaParaConferir();

    $this->{$method}("/notas-entrada/{$nota->id}/{$sufixo}")->assertRedirect(route('login'));
})->with([['get', 'conferir'], ['post', 'receber']]);

describe('conferência', function () {
    it('mostra os itens sugerindo o SKU pela memória do fornecedor e pelo GTIN', function () {
        $nota = notaParaConferir();
        $camiseta = Sku::factory()->create(['codigo' => 'CAM-01']);
        $meia = Sku::factory()->create(['codigo' => 'MEIA-01', 'gtin' => '7890000000017']);
        $fornecedor = Fornecedor::factory()->create(['cpf_cnpj' => '98765432000110']);
        FornecedorProduto::query()->create(['fornecedor_id' => $fornecedor->id, 'codigo' => 'CAM-CX', 'sku_id' => $camiseta->id, 'fator' => 12]);
        Estoque::factory()->for($meia)->create(['quantidade_fisica' => 4, 'deposito_id' => 1]);

        $this->actingAs($this->user)
            ->get(route('notas-entrada.conferir', $nota))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('notas-entrada/conferir')
                ->where('conferencia.nota.numero', 1234)
                ->has('conferencia.itens', 2)
                ->where('conferencia.itens.0.sku.codigo', 'CAM-01')
                ->where('conferencia.itens.0.fator', 12)
                ->where('conferencia.itens.0.sugestao', 'memoria')
                ->where('conferencia.itens.0.custo_total', 12000)
                ->where('conferencia.itens.1.sku.codigo', 'MEIA-01')
                ->where('conferencia.itens.1.sku.disponivel', 4)
                ->where('conferencia.itens.1.sugestao', 'gtin')
            );
    });

    it('não sugere nada quando não há memória nem GTIN conhecido', function () {
        $nota = notaParaConferir();

        $this->actingAs($this->user)
            ->get(route('notas-entrada.conferir', $nota))
            ->assertInertia(fn (Assert $page) => $page
                ->where('conferencia.itens.0.sku', null)
                ->where('conferencia.itens.0.fator', 1)
                ->where('conferencia.itens.0.sugestao', null)
            );
    });

    it('não abre nota que não está "a conferir"', function (NotaEntradaSituacao $situacao) {
        $nota = notaParaConferir();
        $nota->update(['situacao' => $situacao]);

        $this->actingAs($this->user)
            ->from(route('notas-entrada.index'))
            ->get(route('notas-entrada.conferir', $nota))
            ->assertRedirect(route('notas-entrada.index'))
            ->assertSessionHasErrors('nota');
    })->with([NotaEntradaSituacao::Resumo, NotaEntradaSituacao::Importada, NotaEntradaSituacao::Ignorada]);
});

describe('recebimento', function () {
    it('cria a compra, dá entrada no estoque com custo por unidade e lembra a ligação', function () {
        $nota = notaParaConferir();
        $camiseta = Sku::factory()->create(['custo_medio' => 0]);
        $meia = Sku::factory()->create(['custo_medio' => 0]);

        receber($nota, [
            ['numero' => 1, 'sku_id' => $camiseta->id, 'fator' => 12, 'ignorar' => false],
            ['numero' => 2, 'sku_id' => $meia->id, 'fator' => 1, 'ignorar' => false],
        ])
            ->assertRedirect(route('notas-entrada.index'))
            ->assertInertiaFlash('toast.message', 'Nota 1234 recebida: 2 SKU(s) com entrada no estoque.');

        $compra = Compra::query()->sole();
        $fornecedor = Fornecedor::query()->sole();

        expect($nota->fresh()->situacao)->toBe(NotaEntradaSituacao::Importada)
            ->and($compra)
            ->status->toBe(CompraStatus::Recebida)
            ->nota_entrada_id->toBe($nota->id)
            ->fornecedor_id->toBe($fornecedor->id)
            ->user_id->toBe($this->user->id)
            ->numero_nota->toBe('1234')
            ->and($fornecedor)
            ->nome->toBe('DISTRIBUIDORA EXEMPLO LTDA')
            ->cpf_cnpj->toBe('98765432000110')
            // 2 CX × 12 = 24 un.; R$ 120,00 ÷ 24 = R$ 5,00
            ->and($compra->itens()->where('sku_id', $camiseta->id)->sole())
            ->quantidade->toBe(24)
            ->custo_unitario->toBe(500)
            ->and(Estoque::query()->where('sku_id', $camiseta->id)->value('quantidade_fisica'))->toBe(24)
            ->and(Estoque::query()->where('sku_id', $meia->id)->value('quantidade_fisica'))->toBe(3)
            ->and($camiseta->fresh()->custo_medio)->toBe(500)
            ->and($meia->fresh()->custo_medio)->toBe(1000)
            ->and(MovimentacaoEstoque::query()->where('sku_id', $camiseta->id)->sole())
            ->tipo->toBe(MovimentacaoEstoqueTipo::Entrada)
            ->origem_type->toBe((new CompraItem)->getMorphClass())
            ->and(FornecedorProduto::query()->where('codigo', 'CAM-CX')->sole())
            ->sku_id->toBe($camiseta->id)
            ->fator->toBe(12);
    });

    it('soma itens da nota ligados ao mesmo SKU e pula os ignorados', function () {
        $nota = notaParaConferir();
        $sku = Sku::factory()->create(['custo_medio' => 0]);

        receber($nota, [
            ['numero' => 1, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false],
            ['numero' => 2, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false],
        ]);

        $item = Compra::query()->sole()->itens()->sole();

        expect($item->quantidade)->toBe(5)
            ->and($item->custo_unitario)->toBe(3000); // (120 + 30) ÷ 5

        $outra = NotaEntrada::factory()->create(['xml' => NfeXmlExemplos::comItens([
            ['codigo' => 'X', 'quantidade' => '1.0000', 'vProd' => '10.00'],
            ['codigo' => 'BRINDE', 'quantidade' => '1.0000', 'vProd' => '0.00'],
        ], chave: '35261298765432000110550010000099991000000019')]);

        receber($outra, [
            ['numero' => 1, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false],
            ['numero' => 2, 'sku_id' => null, 'fator' => 1, 'ignorar' => true],
        ])->assertSessionHasNoErrors();

        expect(FornecedorProduto::query()->where('codigo', 'BRINDE')->exists())->toBeFalse();
    });

    it('valida as decisões dos itens sem mexer no estoque', function (Closure $itens, string $campo) {
        $nota = notaParaConferir();
        $sku = Sku::factory()->create();
        $kit = Sku::factory()->kit()->create();

        receber($nota, $itens($sku, $kit))->assertSessionHasErrors($campo);

        expect($nota->fresh()->situacao)->toBe(NotaEntradaSituacao::Disponivel)
            ->and(Compra::query()->count())->toBe(0)
            ->and(MovimentacaoEstoque::query()->count())->toBe(0);
    })->with([
        'item sem SKU' => [fn (Sku $sku) => [
            ['numero' => 1, 'sku_id' => null, 'fator' => 1, 'ignorar' => false],
            ['numero' => 2, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false],
        ], 'itens.0.sku_id'],
        'kit como SKU' => [fn (Sku $sku, Sku $kit) => [
            ['numero' => 1, 'sku_id' => $kit->id, 'fator' => 1, 'ignorar' => false],
            ['numero' => 2, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false],
        ], 'itens.0.sku_id'],
        'fator zero' => [fn (Sku $sku) => [
            ['numero' => 1, 'sku_id' => $sku->id, 'fator' => 0, 'ignorar' => false],
            ['numero' => 2, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false],
        ], 'itens.0.fator'],
        'item faltando' => [fn (Sku $sku) => [
            ['numero' => 1, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false],
        ], 'itens'],
        'todos ignorados' => [fn () => [
            ['numero' => 1, 'sku_id' => null, 'fator' => 1, 'ignorar' => true],
            ['numero' => 2, 'sku_id' => null, 'fator' => 1, 'ignorar' => true],
        ], 'itens'],
    ]);

    it('recusa quantidade fracionada em unidades', function () {
        $nota = NotaEntrada::factory()->create(['xml' => NfeXmlExemplos::comItens([
            ['codigo' => 'KG', 'unidade' => 'KG', 'quantidade' => '2.5000', 'vProd' => '25.00'],
        ])]);
        $sku = Sku::factory()->create();

        receber($nota, [['numero' => 1, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false]])
            ->assertSessionHasErrors(['itens.0.fator' => 'A quantidade em unidades precisa ser um número inteiro: ajuste o fator.']);

        receber($nota, [['numero' => 1, 'sku_id' => $sku->id, 'fator' => 2, 'ignorar' => false]])
            ->assertSessionHasNoErrors();

        expect(Estoque::query()->where('sku_id', $sku->id)->value('quantidade_fisica'))->toBe(5);
    });

    it('não recebe a mesma nota duas vezes', function () {
        $nota = notaParaConferir();
        $sku = Sku::factory()->create();
        $itens = [
            ['numero' => 1, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false],
            ['numero' => 2, 'sku_id' => $sku->id, 'fator' => 1, 'ignorar' => false],
        ];

        receber($nota, $itens)->assertSessionHasNoErrors();
        receber($nota, $itens)->assertSessionHasErrors('nota');

        expect(Compra::query()->count())->toBe(1)
            ->and(Estoque::query()->where('sku_id', $sku->id)->value('quantidade_fisica'))->toBe(5);
    });
});
