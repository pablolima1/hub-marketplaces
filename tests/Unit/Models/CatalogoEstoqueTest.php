<?php

use App\Enums\CompraStatus;
use App\Enums\DepositoTipo;
use App\Enums\MovimentacaoEstoqueTipo;
use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\Deposito;
use App\Models\Estoque;
use App\Models\Fornecedor;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\Sku;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

it('cria o depósito padrão "Próprio" junto com a migration', function () {
    $deposito = Deposito::query()->where('padrao', true)->sole();

    expect($deposito->nome)->toBe('Próprio')
        ->and($deposito->tipo)->toBe(DepositoTipo::Proprio)
        ->and($deposito->ativo)->toBeTrue();
});

describe('skus', function () {
    it('não aceita dois SKUs com o mesmo código', function () {
        Sku::factory()->create(['codigo' => 'CAM-AZ-M']);

        Sku::factory()->create(['codigo' => 'CAM-AZ-M']);
    })->throws(QueryException::class);

    it('guarda o GTIN somente com dígitos e os atributos como array', function () {
        $sku = Sku::factory()->create([
            'gtin' => '789-1234-56789-0',
            'atributos' => ['cor' => 'Azul', 'tamanho' => 'M'],
        ]);

        expect($sku->refresh()->gtin)->toBe('7891234567890')
            ->and($sku->atributos)->toBe(['cor' => 'Azul', 'tamanho' => 'M']);
    });

    it('é removido junto com o produto quando não tem histórico', function () {
        $sku = Sku::factory()->create();

        $sku->produto->delete();

        expect(Sku::query()->whereKey($sku->id)->exists())->toBeFalse();
    });

    it('não pode ser removido se já tem movimentação de estoque', function () {
        $sku = Sku::factory()->create();
        MovimentacaoEstoque::factory()->for($sku)->create();

        $sku->delete();
    })->throws(QueryException::class);
});

describe('kits', function () {
    it('relaciona os componentes com a quantidade de cada um', function () {
        $camiseta = Sku::factory()->create();
        $meia = Sku::factory()->create();
        $kit = Sku::factory()->kit()->create();

        $kit->componentes()->attach([
            $camiseta->id => ['quantidade' => 2],
            $meia->id => ['quantidade' => 3],
        ]);

        $quantidades = $kit->componentes()->get()
            ->mapWithKeys(fn (Sku $sku): array => [$sku->id => $sku->pivot->quantidade]);

        expect($kit->kit)->toBeTrue()
            ->and($quantidades->all())->toBe([$camiseta->id => 2, $meia->id => 3])
            ->and($camiseta->kits()->pluck('skus.id')->all())->toBe([$kit->id]);
    });

    it('não repete o mesmo componente no kit', function () {
        $componente = Sku::factory()->create();
        $kit = Sku::factory()->kit()->create();

        $kit->componentes()->attach($componente->id, ['quantidade' => 1]);
        $kit->componentes()->attach($componente->id, ['quantidade' => 2]);
    })->throws(QueryException::class);

    it('impede remover um SKU que é componente de kit', function () {
        $componente = Sku::factory()->create();
        Sku::factory()->kit()->create()->componentes()->attach($componente->id, ['quantidade' => 1]);

        $componente->delete();
    })->throws(QueryException::class);
});

describe('estoques', function () {
    it('calcula o disponível como físico menos reservado', function () {
        $estoque = Estoque::factory()->create(['quantidade_fisica' => 10, 'quantidade_reservada' => 3]);

        expect($estoque->quantidade_disponivel)->toBe(7);
    });

    it('aceita saldo físico negativo quando vendeu além do estoque', function () {
        $estoque = Estoque::factory()->create(['quantidade_fisica' => -2]);

        expect($estoque->refresh()->quantidade_fisica)->toBe(-2);
    });

    it('tem um único saldo por SKU e depósito', function () {
        $estoque = Estoque::factory()->create();

        Estoque::factory()->create(['sku_id' => $estoque->sku_id, 'deposito_id' => $estoque->deposito_id]);
    })->throws(QueryException::class);
});

describe('movimentações', function () {
    it('registra só a data de criação e aponta para o documento de origem', function () {
        $item = CompraItem::factory()->create();

        $movimentacao = MovimentacaoEstoque::factory()->create([
            'sku_id' => $item->sku_id,
            'tipo' => MovimentacaoEstoqueTipo::Entrada,
            'origem_type' => $item->getMorphClass(),
            'origem_id' => $item->id,
        ])->refresh();

        expect($movimentacao->tipo)->toBe(MovimentacaoEstoqueTipo::Entrada)
            ->and($movimentacao->created_at)->not->toBeNull()
            ->and($movimentacao->getAttributes())->not->toHaveKey('updated_at')
            ->and($movimentacao->origem)->toBeInstanceOf(CompraItem::class)
            ->and($movimentacao->origem?->getKey())->toBe($item->id);
    });
});

describe('compras', function () {
    it('nasce como rascunho no depósito padrão, com itens', function () {
        $compra = Compra::factory()->has(CompraItem::factory()->count(2), 'itens')->create();

        expect($compra->status)->toBe(CompraStatus::Rascunho)
            ->and($compra->deposito->padrao)->toBeTrue()
            ->and($compra->itens)->toHaveCount(2);
    });

    it('impede remover fornecedor que tem compras', function () {
        $compra = Compra::factory()->create();

        $compra->fornecedor?->delete();
    })->throws(QueryException::class);

    it('guarda o CNPJ do fornecedor sem máscara', function () {
        $fornecedor = Fornecedor::factory()->create(['cpf_cnpj' => '11.222.333/0001-81']);

        expect($fornecedor->refresh()->cpf_cnpj)->toBe('11222333000181');
    });
});

it('popula o banco de desenvolvimento com estoque coerente com o histórico', function () {
    $this->seed(DatabaseSeeder::class);

    $kit = Sku::query()->where('kit', true)->sole();

    expect(Produto::query()->count())->toBeGreaterThan(0)
        ->and($kit->componentes()->count())->toBe(2)
        ->and($kit->estoques()->exists())->toBeFalse();

    Estoque::query()->each(function (Estoque $estoque): void {
        expect($estoque->quantidade_fisica)->toBe(
            (int) MovimentacaoEstoque::query()->where('sku_id', $estoque->sku_id)->sum('quantidade'),
        );
    });
});
