<?php

use App\Enums\NotaEntradaSituacao;
use App\Models\CertificadoDigital;
use App\Models\NotaEntrada;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\NfeXmlExemplos;

beforeEach(function () {
    $this->user = User::factory()->create();
});

function xmlUpload(string $conteudo, string $nome = 'nota.xml'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nome, $conteudo);
}

/**
 * @param  list<UploadedFile>  $arquivos
 */
function importarXml(array $arquivos): TestResponse
{
    return test()->actingAs(test()->user)
        ->from(route('notas-entrada.index'))
        ->post(route('notas-entrada.importar'), ['arquivos' => $arquivos]);
}

it('exige login', function () {
    $this->post(route('notas-entrada.importar'))->assertRedirect(route('login'));
});

it('importa o XML completo como nota a conferir', function () {
    importarXml([xmlUpload("\u{FEFF}".NfeXmlExemplos::completa())])
        ->assertRedirect(route('notas-entrada.index'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1 nota(s) importada(s).']);

    expect(NotaEntrada::query()->sole())
        ->chave->toBe(NfeXmlExemplos::CHAVE)
        ->situacao->toBe(NotaEntradaSituacao::Disponivel)
        ->origem->toBe('upload')
        ->nsu->toBeNull()
        ->numero->toBe(1234)
        ->emitente_cnpj->toBe('98765432000110')
        ->valor_total->toBe(153490);
});

it('completa a nota que veio da SEFAZ só com o resumo e não duplica as que já têm XML', function () {
    $resumo = NotaEntrada::factory()->resumo()->create(['chave' => NfeXmlExemplos::CHAVE]);
    $outraChave = '35261298765432000110550010000099991000000019';
    NotaEntrada::factory()->create(['chave' => $outraChave]);

    importarXml([
        xmlUpload(NfeXmlExemplos::completa(), 'a.xml'),
        xmlUpload(NfeXmlExemplos::completa($outraChave), 'b.xml'),
    ])->assertInertiaFlash('toast', [
        'type' => 'success',
        'message' => '1 completada(s) com o XML; 1 já estava(m) no hub.',
    ]);

    expect($resumo->fresh())
        ->situacao->toBe(NotaEntradaSituacao::Disponivel)
        ->xml->not->toBeNull()
        ->origem->toBe('sefaz')
        ->and(NotaEntrada::query()->count())->toBe(2);
});

it('importa os arquivos válidos e lista os que falharam', function () {
    importarXml([
        xmlUpload(NfeXmlExemplos::completa(), 'boa.xml'),
        xmlUpload(NfeXmlExemplos::resumo('35261298765432000110550010000099991000000019'), 'resumo.xml'),
        xmlUpload('<html>não é nota</html>', 'pagina.xml'),
    ])->assertInertiaFlash('toast', [
        'type' => 'warning',
        'message' => '1 nota(s) importada(s). Não importados: resumo.xml é só o resumo da nota (envie o XML completo); '
            .'pagina.xml não é um XML de NF-e válido.',
    ]);

    expect(NotaEntrada::query()->count())->toBe(1);
});

it('com certificado cadastrado, recusa nota emitida para outro CNPJ', function () {
    CertificadoDigital::factory()->create(['cnpj' => '11222333000181']);

    importarXml([xmlUpload(NfeXmlExemplos::completa(), 'outra.xml')])
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'Não importados: outra.xml não foi emitida para o seu CNPJ.',
        ]);

    expect(NotaEntrada::query()->count())->toBe(0);
});

it('com certificado do destinatário, aceita a nota', function () {
    CertificadoDigital::factory()->create(['cnpj' => '12345678000195']);

    importarXml([xmlUpload(NfeXmlExemplos::completa())])->assertSessionHasNoErrors();

    expect(NotaEntrada::query()->count())->toBe(1);
});

it('valida os arquivos enviados', function (Closure $arquivos, string $campo) {
    importarXml($arquivos())->assertSessionHasErrors($campo);

    expect(NotaEntrada::query()->count())->toBe(0);
})->with([
    'nenhum arquivo' => [fn () => [], 'arquivos'],
    'extensão errada' => [fn () => [UploadedFile::fake()->create('nota.pdf', 10)], 'arquivos.0'],
    'arquivo grande' => [fn () => [UploadedFile::fake()->create('nota.xml', 3000)], 'arquivos.0'],
    'arquivos demais' => [fn () => array_fill(0, 51, xmlUpload(NfeXmlExemplos::completa())), 'arquivos'],
]);
