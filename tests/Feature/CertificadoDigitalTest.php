<?php

use App\Models\CertificadoDigital;
use App\Models\User;
use App\Services\Contracts\SefazClientInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fakes\FakeSefazClient;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->sefaz = new FakeSefazClient;
    $this->sefaz->certificado = FakeSefazClient::dadosCertificado();
    $this->app->instance(SefazClientInterface::class, $this->sefaz);
});

function arquivoPfx(string $nome = 'certificado.pfx'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nome, 'conteudo-binario-do-pfx');
}

it('exige login', function (string $method) {
    $this->{$method}('/settings/certificado')->assertRedirect(route('login'));
})->with(['get', 'post', 'delete']);

it('salva o certificado com os dados lidos do arquivo, criptografando arquivo e senha', function () {
    $this->actingAs($this->user)
        ->post(route('certificado.update'), ['certificado' => arquivoPfx(), 'senha' => 'senha-certa', 'uf' => 'SP'])
        ->assertRedirect(route('certificado.edit'))
        ->assertInertiaFlash('toast.message', 'Certificado digital salvo.');

    $certificado = CertificadoDigital::query()->sole();
    $gravado = DB::table('certificados_digitais')->sole();

    expect($certificado)
        ->cnpj->toBe('12345678000195')
        ->uf->toBe('SP')
        ->senha->toBe('senha-certa')
        ->and(base64_decode($certificado->pfx))->toBe('conteudo-binario-do-pfx')
        ->and($gravado->senha)->not->toContain('senha-certa')
        ->and($gravado->pfx)->not->toContain(base64_encode('conteudo-binario-do-pfx'));
});

it('substitui o certificado anterior', function () {
    CertificadoDigital::factory()->create(['cnpj' => '99999999000191']);

    $this->actingAs($this->user)
        ->post(route('certificado.update'), ['certificado' => arquivoPfx(), 'senha' => 'senha-certa', 'uf' => 'MG']);

    expect(CertificadoDigital::query()->sole())
        ->cnpj->toBe('12345678000195')
        ->uf->toBe('MG');
});

it('recusa senha errada, certificado vencido e arquivo de outro tipo', function (Closure $preparar, array $dados, string $erro) {
    $preparar($this->sefaz);

    $this->actingAs($this->user)
        ->post(route('certificado.update'), [...['certificado' => arquivoPfx(), 'senha' => 'senha-certa', 'uf' => 'SP'], ...$dados])
        ->assertSessionHasErrors(['certificado' => $erro]);

    expect(CertificadoDigital::query()->count())->toBe(0);
})->with([
    'senha errada' => [fn () => null, ['senha' => 'errada'], 'Não foi possível abrir o certificado. Confira a senha.'],
    'vencido' => [fn (FakeSefazClient $sefaz) => $sefaz->certificado = FakeSefazClient::dadosCertificado('-1 day'), [], 'Este certificado está vencido.'],
    'outro tipo' => [fn () => null, ['certificado' => UploadedFile::fake()->create('foto.jpg', 10)], 'Envie o arquivo do certificado A1 (.pfx ou .p12).'],
]);

it('mostra o certificado sem expor arquivo nem senha', function () {
    CertificadoDigital::factory()->create();

    $this->actingAs($this->user)
        ->get(route('certificado.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/certificado')
            ->where('certificado.cnpj', '12345678000195')
            ->missing('certificado.pfx')
            ->missing('certificado.senha')
        )
        ->assertDontSee('senha-de-teste');
});

it('remove o certificado', function () {
    CertificadoDigital::factory()->create();

    $this->actingAs($this->user)
        ->delete(route('certificado.destroy'))
        ->assertRedirect(route('certificado.edit'));

    expect(CertificadoDigital::query()->count())->toBe(0);
});
