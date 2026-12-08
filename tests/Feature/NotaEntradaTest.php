<?php

use App\Enums\NotaEntradaSituacao;
use App\Models\CertificadoDigital;
use App\Models\NotaEntrada;
use App\Models\User;
use App\Services\Contracts\SefazClientInterface;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fakes\FakeSefazClient;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->sefaz = new FakeSefazClient;
    $this->app->instance(SefazClientInterface::class, $this->sefaz);
});

it('exige login', function (string $method, string $uri) {
    $nota = NotaEntrada::factory()->create();

    $this->{$method}(str_replace('{id}', (string) $nota->id, $uri))->assertRedirect(route('login'));
})->with([
    ['get', '/notas-entrada'],
    ['post', '/notas-entrada/sincronizar'],
    ['patch', '/notas-entrada/{id}/ignorar'],
    ['patch', '/notas-entrada/{id}/restaurar'],
]);

it('lista as notas mais recentes primeiro, sem o XML', function () {
    NotaEntrada::factory()->create(['emitida_em' => now()->subDays(5), 'emitente_nome' => 'Antiga']);
    NotaEntrada::factory()->create(['emitida_em' => now()->subDay(), 'emitente_nome' => 'Recente']);

    $this->actingAs($this->user)
        ->get(route('notas-entrada.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notas-entrada/index')
            ->has('notas.data', 2)
            ->where('notas.data.0.emitente_nome', 'Recente')
            ->missing('notas.data.0.xml')
            ->where('temCertificado', false)
            ->has('situacaoOptions', 5)
        );
});

it('busca por fornecedor, CNPJ com máscara ou número e filtra por situação', function (array $query) {
    $alvo = NotaEntrada::factory()->create(['emitente_nome' => 'Distribuidora Alvo', 'emitente_cnpj' => '98765432000110', 'numero' => 4321]);
    NotaEntrada::factory()->create(['emitente_nome' => 'Outra', 'emitente_cnpj' => '11111111000111', 'numero' => 1, 'situacao' => NotaEntradaSituacao::Ignorada]);

    $this->actingAs($this->user)
        ->get(route('notas-entrada.index', $query))
        ->assertInertia(fn (Assert $page) => $page
            ->has('notas.data', 1)
            ->where('notas.data.0.id', $alvo->id)
        );
})->with([
    'nome' => [['busca' => 'alvo']],
    'CNPJ com máscara' => [['busca' => '98.765.432/0001-10']],
    'número' => [['busca' => '4321']],
    'situação' => [['situacao' => 'disponivel']],
]);

it('ignora e restaura uma nota', function () {
    $nota = NotaEntrada::factory()->create();

    $this->actingAs($this->user)->patch(route('notas-entrada.ignorar', $nota))->assertRedirect();
    expect($nota->fresh()->situacao)->toBe(NotaEntradaSituacao::Ignorada);

    $this->actingAs($this->user)->patch(route('notas-entrada.restaurar', $nota))->assertRedirect();
    expect($nota->fresh()->situacao)->toBe(NotaEntradaSituacao::Disponivel);
});

it('restaura para "aguardando XML" a nota que só tem o resumo', function () {
    $nota = NotaEntrada::factory()->resumo()->create(['situacao' => NotaEntradaSituacao::Ignorada]);

    $this->actingAs($this->user)->patch(route('notas-entrada.restaurar', $nota));

    expect($nota->fresh()->situacao)->toBe(NotaEntradaSituacao::Resumo);
});

it('não ignora nota já importada', function () {
    $nota = NotaEntrada::factory()->create(['situacao' => NotaEntradaSituacao::Importada]);

    $this->actingAs($this->user)
        ->patch(route('notas-entrada.ignorar', $nota))
        ->assertSessionHasErrors('nota');

    expect($nota->fresh()->situacao)->toBe(NotaEntradaSituacao::Importada);
});

it('consulta a SEFAZ pelo botão e avisa o resultado', function () {
    CertificadoDigital::factory()->create();

    $this->actingAs($this->user)
        ->from(route('notas-entrada.index'))
        ->post(route('notas-entrada.sincronizar'))
        ->assertRedirect(route('notas-entrada.index'))
        ->assertInertiaFlash('toast.type', 'success');

    expect($this->sefaz->nsusConsultados)->toBe([0]);
});

it('avisa quando não dá para consultar', function () {
    $this->actingAs($this->user)
        ->from(route('notas-entrada.index'))
        ->post(route('notas-entrada.sincronizar'))
        ->assertInertiaFlash('toast.type', 'info');
});
