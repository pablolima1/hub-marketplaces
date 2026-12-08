<?php

use App\Enums\NotaEntradaSituacao;
use App\Models\CertificadoDigital;
use App\Models\DfeSincronizacao;
use App\Models\NotaEntrada;
use App\Services\Contracts\SefazClientInterface;
use App\Services\NotaEntradaSincronizacaoService;
use Tests\Fakes\FakeSefazClient;
use Tests\Fakes\NfeXmlExemplos;

beforeEach(function () {
    $this->sefaz = new FakeSefazClient;
    $this->app->instance(SefazClientInterface::class, $this->sefaz);
    $this->sincronizar = fn (): array => app(NotaEntradaSincronizacaoService::class)->sincronizar();
});

/**
 * @param  list<array{nsu: int, schema: string, xml: string}>  $documentos
 * @return array{status: string, mensagem: string, ultimo_nsu: int, maximo_nsu: int, documentos: list<array{nsu: int, schema: string, xml: string}>}
 */
function respostaDistribuicao(array $documentos, int $ultimo, int $maximo, string $status = '138'): array
{
    return ['status' => $status, 'mensagem' => 'Documento(s) localizado(s)', 'ultimo_nsu' => $ultimo, 'maximo_nsu' => $maximo, 'documentos' => $documentos];
}

it('não consulta sem certificado ou com certificado vencido', function (Closure $preparar, string $mensagem) {
    $preparar();

    expect(($this->sincronizar)())
        ->executou->toBeFalse()
        ->mensagem->toContain($mensagem)
        ->and($this->sefaz->nsusConsultados)->toBe([]);
})->with([
    'sem certificado' => [fn () => null, 'Cadastre o certificado'],
    'vencido' => [fn () => CertificadoDigital::factory()->create(['valido_ate' => now()->subDay()]), 'vencido'],
]);

it('respeita o intervalo exigido pela SEFAZ', function () {
    $certificado = CertificadoDigital::factory()->create();
    DfeSincronizacao::query()->create(['cnpj' => $certificado->cnpj, 'proxima_consulta_em' => now()->addMinutes(30)]);

    expect(($this->sincronizar)()['executou'])->toBeFalse()
        ->and($this->sefaz->nsusConsultados)->toBe([]);
});

it('grava resumos e notas completas, avança o NSU e registra a ciência dos resumos', function () {
    $certificado = CertificadoDigital::factory()->create();
    $chaveResumo = '35261211111111000111550010000000071000000017';
    $this->sefaz->distribuicoes = [respostaDistribuicao([
        ['nsu' => 11, 'schema' => 'resNFe_v1.01.xsd', 'xml' => NfeXmlExemplos::resumo($chaveResumo)],
        ['nsu' => 12, 'schema' => 'procNFe_v4.00.xsd', 'xml' => NfeXmlExemplos::completa()],
        ['nsu' => 13, 'schema' => 'resCTe_v1.00.xsd', 'xml' => '<resCTe/>'],
    ], ultimo: 13, maximo: 13)];

    $resultado = ($this->sincronizar)();

    $sincronizacao = DfeSincronizacao::query()->where('cnpj', $certificado->cnpj)->sole();

    expect($resultado)
        ->executou->toBeTrue()
        ->documentos->toBe(2)
        ->ciencias->toBe(1)
        ->and(NotaEntrada::query()->where('chave', $chaveResumo)->sole())
        ->situacao->toBe(NotaEntradaSituacao::Resumo)
        ->xml->toBeNull()
        ->ciencia_em->not->toBeNull()
        ->and(NotaEntrada::query()->where('chave', NfeXmlExemplos::CHAVE)->sole())
        ->situacao->toBe(NotaEntradaSituacao::Disponivel)
        ->numero->toBe(1234)
        ->xml->not->toBeNull()
        ->and($this->sefaz->ciencias)->toBe([$chaveResumo])
        ->and($sincronizacao)
        ->ultimo_nsu->toBe(13)
        ->ultimo_status->toBe('138')
        ->and($sincronizacao->proxima_consulta_em?->isFuture())->toBeTrue();
});

it('continua lendo as páginas até alcançar o último NSU', function () {
    CertificadoDigital::factory()->create();
    $this->sefaz->distribuicoes = [
        respostaDistribuicao([], ultimo: 50, maximo: 120),
        respostaDistribuicao([], ultimo: 100, maximo: 120),
        respostaDistribuicao([], ultimo: 120, maximo: 120),
    ];

    ($this->sincronizar)();

    expect($this->sefaz->nsusConsultados)->toBe([0, 50, 100]);
});

it('completa a nota que só tinha o resumo quando chega o XML', function () {
    CertificadoDigital::factory()->create();
    NotaEntrada::factory()->resumo()->create(['chave' => NfeXmlExemplos::CHAVE, 'ciencia_em' => now()]);
    $this->sefaz->distribuicoes = [respostaDistribuicao([
        ['nsu' => 20, 'schema' => 'procNFe_v4.00.xsd', 'xml' => NfeXmlExemplos::completa()],
    ], ultimo: 20, maximo: 20)];

    ($this->sincronizar)();

    expect(NotaEntrada::query()->sole())
        ->situacao->toBe(NotaEntradaSituacao::Disponivel)
        ->xml->toContain('nfeProc');
});

it('marca como cancelada a nota com evento de cancelamento, exceto se já foi importada', function (NotaEntradaSituacao $antes, NotaEntradaSituacao $depois) {
    CertificadoDigital::factory()->create();
    NotaEntrada::factory()->create(['chave' => NfeXmlExemplos::CHAVE, 'situacao' => $antes]);
    $this->sefaz->distribuicoes = [respostaDistribuicao([
        ['nsu' => 30, 'schema' => 'resEvento_v1.01.xsd', 'xml' => NfeXmlExemplos::evento()],
    ], ultimo: 30, maximo: 30)];

    ($this->sincronizar)();

    expect(NotaEntrada::query()->sole()->situacao)->toBe($depois);
})->with([
    'a conferir' => [NotaEntradaSituacao::Disponivel, NotaEntradaSituacao::Cancelada],
    'importada' => [NotaEntradaSituacao::Importada, NotaEntradaSituacao::Importada],
]);

it('agenda a próxima consulta quando não há documentos', function () {
    $certificado = CertificadoDigital::factory()->create();
    $this->sefaz->distribuicoes = [respostaDistribuicao([], ultimo: 7, maximo: 7, status: '137')];

    ($this->sincronizar)();

    expect(DfeSincronizacao::query()->where('cnpj', $certificado->cnpj)->sole())
        ->ultimo_nsu->toBe(7)
        ->ultimo_status->toBe('137')
        ->and(DfeSincronizacao::query()->sole()->proxima_consulta_em?->isFuture())->toBeTrue();
});

it('guarda a mensagem quando a comunicação falha, sem perder o NSU', function () {
    $certificado = CertificadoDigital::factory()->create();
    DfeSincronizacao::query()->create(['cnpj' => $certificado->cnpj, 'ultimo_nsu' => 40]);
    $this->sefaz->distribuicoes = [new RuntimeException('Falha na comunicação com a SEFAZ: timeout')];

    ($this->sincronizar)();

    expect(DfeSincronizacao::query()->sole())
        ->ultimo_nsu->toBe(40)
        ->ultima_mensagem->toContain('timeout');
});

it('não marca ciência quando a SEFAZ recusa o evento', function () {
    CertificadoDigital::factory()->create();
    NotaEntrada::factory()->resumo()->create();
    $this->sefaz->respostaCiencia = ['status' => '650', 'mensagem' => 'Rejeição'];

    ($this->sincronizar)();

    expect(NotaEntrada::query()->sole()->ciencia_em)->toBeNull();
});

it('roda pelo comando agendado', function () {
    $this->artisan('nfe:sincronizar')
        ->expectsOutputToContain('Cadastre o certificado')
        ->assertSuccessful();
});
