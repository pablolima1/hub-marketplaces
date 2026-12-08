<?php

use App\Enums\MovimentacaoEstoqueTipo;
use App\Models\CompraItem;
use App\Models\Deposito;
use App\Models\Estoque;
use App\Models\MovimentacaoEstoque;
use App\Models\Sku;
use App\Models\User;
use App\Services\EstoqueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function () {
    $this->service = app(EstoqueService::class);
    $this->deposito = Deposito::query()->where('padrao', true)->sole();
});

function saldoFisico(Sku $sku, Deposito $deposito): ?int
{
    return Estoque::query()->whereBelongsTo($sku)->whereBelongsTo($deposito)->value('quantidade_fisica');
}

describe('entrada', function () {
    it('soma ao saldo do depósito padrão e grava a movimentação com origem e usuário', function () {
        $sku = Sku::factory()->create(['custo_medio' => 0]);
        $origem = CompraItem::factory()->create();
        $user = User::factory()->create();
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 4]);

        $movimentacoes = $this->service->entrada($sku, 6, custoUnitario: 1000, origem: $origem, user: $user, observacao: 'NF 123');

        expect(saldoFisico($sku, $this->deposito))->toBe(10)
            ->and($movimentacoes)->toHaveCount(1)
            ->and($movimentacoes->sole()->fresh())
            ->tipo->toBe(MovimentacaoEstoqueTipo::Entrada)
            ->quantidade->toBe(6)
            ->saldo_apos->toBe(10)
            ->custo_unitario->toBe(1000)
            ->origem_type->toBe($origem->getMorphClass())
            ->origem_id->toBe($origem->id)
            ->user_id->toBe($user->id)
            ->observacao->toBe('NF 123');
    });

    it('cria a linha de saldo quando o SKU ainda não tem estoque no depósito', function () {
        $sku = Sku::factory()->create();
        $outroDeposito = Deposito::factory()->create();

        $this->service->entrada($sku, 3, deposito: $outroDeposito);

        expect(saldoFisico($sku, $outroDeposito))->toBe(3)
            ->and(saldoFisico($sku, $this->deposito))->toBeNull();
    });

    it('recalcula o custo médio ponderado pelo saldo de todos os depósitos', function () {
        $sku = Sku::factory()->create(['custo_medio' => 1000]);
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 6]);
        Estoque::factory()->for($sku)->for(Deposito::factory())->create(['quantidade_fisica' => 4]);

        $this->service->entrada($sku, 10, custoUnitario: 1501);

        // (10 × 1000 + 10 × 1501) ÷ 20 = 1250,5 → 1251
        expect($sku->fresh()->custo_medio)->toBe(1251);
    });

    it('usa o custo da entrada como custo médio quando o saldo está zerado ou negativo', function (int $saldo) {
        $sku = Sku::factory()->create(['custo_medio' => 1000]);
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => $saldo]);

        $this->service->entrada($sku, 5, custoUnitario: 3000);

        expect($sku->fresh()->custo_medio)->toBe(3000);
    })->with([0, -3]);

    it('mantém o custo médio em entrada sem custo e em devolução', function (MovimentacaoEstoqueTipo $tipo, ?int $custo) {
        $sku = Sku::factory()->create(['custo_medio' => 1000]);
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 5]);

        $movimentacao = $this->service->entrada($sku, 5, $tipo, $custo)->sole();

        expect($sku->fresh()->custo_medio)->toBe(1000)
            ->and($movimentacao->custo_unitario)->toBe(1000);
    })->with([
        'entrada sem custo' => [MovimentacaoEstoqueTipo::Entrada, null],
        'devolução com custo' => [MovimentacaoEstoqueTipo::Devolucao, 9999],
    ]);

    it('devolve os componentes no cancelamento de uma venda de kit', function () {
        [$kit, $camiseta, $meia] = criarKit(camiseta: 2, meia: 3);

        $movimentacoes = $this->service->entrada($kit, 2, MovimentacaoEstoqueTipo::Cancelamento);

        expect($movimentacoes->pluck('sku_id')->all())->toBe([$camiseta->id, $meia->id])
            ->and($movimentacoes->pluck('tipo')->unique()->all())->toBe([MovimentacaoEstoqueTipo::Cancelamento])
            ->and(saldoFisico($camiseta, $this->deposito))->toBe(4)
            ->and(saldoFisico($meia, $this->deposito))->toBe(6)
            ->and(saldoFisico($kit, $this->deposito))->toBeNull();
    });

    it('rejeita entrada inválida sem alterar nada', function (Closure $chamada, string $mensagem) {
        expect(fn () => $chamada($this->service))->toThrow(InvalidArgumentException::class, $mensagem)
            ->and(MovimentacaoEstoque::query()->count())->toBe(0)
            ->and(Estoque::query()->count())->toBe(0);
    })->with([
        'quantidade zero' => [fn (EstoqueService $s) => $s->entrada(Sku::factory()->create(), 0), 'maior que zero'],
        'tipo venda' => [fn (EstoqueService $s) => $s->entrada(Sku::factory()->create(), 1, MovimentacaoEstoqueTipo::Venda), 'não é uma entrada'],
        'tipo ajuste' => [fn (EstoqueService $s) => $s->entrada(Sku::factory()->create(), 1, MovimentacaoEstoqueTipo::Ajuste), 'não é uma entrada'],
        'custo negativo' => [fn (EstoqueService $s) => $s->entrada(Sku::factory()->create(), 1, custoUnitario: -1), 'negativo'],
        'compra de kit' => [fn (EstoqueService $s) => $s->entrada(criarKit(1, 1)[0], 1), 'Kits não recebem entrada'],
    ]);
});

describe('saida', function () {
    it('baixa o saldo e grava a venda com o custo médio do momento', function () {
        $sku = Sku::factory()->create(['custo_medio' => 1234]);
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 10]);

        $movimentacao = $this->service->saida($sku, 3)->sole();

        expect(saldoFisico($sku, $this->deposito))->toBe(7)
            ->and($movimentacao)
            ->tipo->toBe(MovimentacaoEstoqueTipo::Venda)
            ->quantidade->toBe(-3)
            ->saldo_apos->toBe(7)
            ->custo_unitario->toBe(1234);
    });

    it('deixa o saldo negativo quando vende acima do estoque', function () {
        $sku = Sku::factory()->create();
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 1]);

        $this->service->saida($sku, 3);

        expect(saldoFisico($sku, $this->deposito))->toBe(-2);
    });

    it('baixa os componentes na venda de um kit', function () {
        [$kit, $camiseta, $meia] = criarKit(camiseta: 2, meia: 3);
        Estoque::factory()->for($camiseta)->for($this->deposito)->create(['quantidade_fisica' => 10]);
        Estoque::factory()->for($meia)->for($this->deposito)->create(['quantidade_fisica' => 10]);

        $movimentacoes = $this->service->saida($kit, 2);

        expect($movimentacoes->pluck('quantidade', 'sku_id')->all())->toBe([$camiseta->id => -4, $meia->id => -6])
            ->and(saldoFisico($camiseta, $this->deposito))->toBe(6)
            ->and(saldoFisico($meia, $this->deposito))->toBe(4);
    });

    it('rejeita venda de kit sem componentes', function () {
        $kit = Sku::factory()->kit()->create();

        $this->service->saida($kit, 1);
    })->throws(InvalidArgumentException::class, 'não tem componentes');

    it('rejeita quantidade negativa', function () {
        $this->service->saida(Sku::factory()->create(), -1);
    })->throws(InvalidArgumentException::class, 'maior que zero');
});

describe('ajustar', function () {
    it('grava a diferença entre a contagem e o saldo', function (int $contada, int $diferenca) {
        $sku = Sku::factory()->create();
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 10]);

        $movimentacao = $this->service->ajustar($sku, $contada, observacao: 'Inventário');

        expect(saldoFisico($sku, $this->deposito))->toBe($contada)
            ->and($movimentacao)
            ->tipo->toBe(MovimentacaoEstoqueTipo::Ajuste)
            ->quantidade->toBe($diferenca)
            ->saldo_apos->toBe($contada);
    })->with([
        'sobra' => [12, 2],
        'falta' => [7, -3],
    ]);

    it('não grava movimentação quando a contagem bate com o saldo', function () {
        $sku = Sku::factory()->create();
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 10]);

        expect($this->service->ajustar($sku, 10))->toBeNull()
            ->and(MovimentacaoEstoque::query()->count())->toBe(0);
    });

    it('rejeita ajuste de kit e contagem negativa', function (Closure $sku, int $contada, string $mensagem) {
        expect(fn () => $this->service->ajustar($sku(), $contada))->toThrow(InvalidArgumentException::class, $mensagem);
    })->with([
        'kit' => [fn () => Sku::factory()->kit()->create(), 1, 'Kits não têm saldo próprio'],
        'negativa' => [fn () => Sku::factory()->create(), -1, 'não pode ser negativa'],
    ]);
});

describe('disponivel', function () {
    it('é a física menos a reservada, e zero sem linha de estoque', function () {
        $sku = Sku::factory()->create();
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 10, 'quantidade_reservada' => 3]);

        expect($this->service->disponivel($sku))->toBe(7)
            ->and($this->service->disponivel(Sku::factory()->create()))->toBe(0);
    });

    it('calcula quantos kits completos dá para montar com os componentes', function () {
        [$kit, $camiseta, $meia] = criarKit(camiseta: 2, meia: 3);
        Estoque::factory()->for($camiseta)->for($this->deposito)->create(['quantidade_fisica' => 9]);
        Estoque::factory()->for($meia)->for($this->deposito)->create(['quantidade_fisica' => 10, 'quantidade_reservada' => 1]);

        // camiseta: 9 ÷ 2 = 4 kits; meia: 9 ÷ 3 = 3 kits
        expect($this->service->disponivel($kit))->toBe(3);
    });

    it('é zero para kit com componente sem estoque, negativo ou sem componentes', function () {
        [$kit, $camiseta, $meia] = criarKit(camiseta: 1, meia: 1);
        Estoque::factory()->for($camiseta)->for($this->deposito)->create(['quantidade_fisica' => -2]);
        Estoque::factory()->for($meia)->for($this->deposito)->create(['quantidade_fisica' => 5]);

        expect($this->service->disponivel($kit))->toBe(0)
            ->and($this->service->disponivel(Sku::factory()->kit()->create()))->toBe(0);
    });

    it('considera só o depósito informado', function () {
        $sku = Sku::factory()->create();
        $outroDeposito = Deposito::factory()->create();
        Estoque::factory()->for($sku)->for($this->deposito)->create(['quantidade_fisica' => 10]);
        Estoque::factory()->for($sku)->for($outroDeposito)->create(['quantidade_fisica' => 4]);

        expect($this->service->disponivel($sku, $outroDeposito))->toBe(4);
    });
});

/**
 * @return array{0: Sku, 1: Sku, 2: Sku} [kit, camiseta, meia]
 */
function criarKit(int $camiseta, int $meia): array
{
    $skuCamiseta = Sku::factory()->create();
    $skuMeia = Sku::factory()->create();
    $kit = Sku::factory()->kit()->create();

    $kit->componentes()->attach([
        $skuCamiseta->id => ['quantidade' => $camiseta],
        $skuMeia->id => ['quantidade' => $meia],
    ]);

    return [$kit, $skuCamiseta, $skuMeia];
}
