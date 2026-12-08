<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\NotaEntradaData;
use App\Enums\NotaEntradaSituacao;
use App\Http\Requests\ImportarNotasEntradaRequest;
use App\Http\Requests\ListNotasEntradaRequest;
use App\Http\Requests\ReceberNotaEntradaRequest;
use App\Models\NotaEntrada;
use App\Models\User;
use App\Services\CertificadoDigitalService;
use App\Services\NotaEntradaConferenciaService;
use App\Services\NotaEntradaImportacaoService;
use App\Services\NotaEntradaService;
use App\Services\NotaEntradaSincronizacaoService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * NF-e de entrada (compras de fornecedores) vindas da SEFAZ ou de upload do XML.
 */
final class NotaEntradaController extends Controller
{
    public function __construct(
        private readonly NotaEntradaService $notaService,
    ) {}

    public function index(ListNotasEntradaRequest $request, CertificadoDigitalService $certificadoService): Response
    {
        Gate::authorize('viewAny', NotaEntrada::class);

        $filtros = $request->toData();

        return Inertia::render('notas-entrada/index', [
            'notas' => NotaEntradaData::collect($this->notaService->listar($filtros), PaginatedDataCollection::class),
            'filtros' => $filtros,
            'situacaoOptions' => NotaEntradaSituacao::options(),
            'temCertificado' => $certificadoService->atual() !== null,
        ]);
    }

    public function sincronizar(NotaEntradaSincronizacaoService $sincronizacao): RedirectResponse
    {
        Gate::authorize('update', NotaEntrada::class);

        $resultado = $sincronizacao->sincronizar();

        Inertia::flash('toast', $resultado['executou']
            ? ['type' => 'success', 'message' => "Consulta feita: {$resultado['documentos']} documento(s) novo(s). SEFAZ: {$resultado['mensagem']}"]
            : ['type' => 'info', 'message' => $resultado['mensagem']]);

        return back();
    }

    public function importar(ImportarNotasEntradaRequest $request, NotaEntradaImportacaoService $importacao): RedirectResponse
    {
        Gate::authorize('update', NotaEntrada::class);

        $resultado = $importacao->importar($request->arquivos());

        Inertia::flash('toast', $this->resumoDaImportacao($resultado));

        return back();
    }

    public function ignorar(NotaEntrada $nota): RedirectResponse
    {
        Gate::authorize('update', NotaEntrada::class);

        $this->notaService->ignorar($nota);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nota ignorada.']);

        return back();
    }

    public function restaurar(NotaEntrada $nota): RedirectResponse
    {
        Gate::authorize('update', NotaEntrada::class);

        $this->notaService->restaurar($nota);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nota restaurada.']);

        return back();
    }

    public function conferir(NotaEntrada $nota, NotaEntradaConferenciaService $conferencia): Response
    {
        Gate::authorize('update', NotaEntrada::class);

        return Inertia::render('notas-entrada/conferir', [
            'conferencia' => $conferencia->montar($nota),
        ]);
    }

    public function receber(
        ReceberNotaEntradaRequest $request,
        NotaEntrada $nota,
        NotaEntradaConferenciaService $conferencia,
        #[CurrentUser] User $user,
    ): RedirectResponse {
        Gate::authorize('update', NotaEntrada::class);

        $compra = $conferencia->receber($nota, $request->toData(), $user);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Nota {$nota->numero} recebida: {$compra->itens()->count()} SKU(s) com entrada no estoque.",
        ]);

        return to_route('notas-entrada.index');
    }

    /**
     * @param  array{importadas: int, completadas: int, duplicadas: int, erros: array<string, string>}  $resultado
     * @return array{type: string, message: string}
     */
    private function resumoDaImportacao(array $resultado): array
    {
        $partes = array_filter([
            $resultado['importadas'] > 0 ? "{$resultado['importadas']} nota(s) importada(s)" : null,
            $resultado['completadas'] > 0 ? "{$resultado['completadas']} completada(s) com o XML" : null,
            $resultado['duplicadas'] > 0 ? "{$resultado['duplicadas']} já estava(m) no hub" : null,
        ]);

        $erros = array_map(
            fn (string $nome, string $erro): string => "{$nome} {$erro}",
            array_keys($resultado['erros']),
            $resultado['erros'],
        );

        if (count($erros) > 3) {
            $erros = [...array_slice($erros, 0, 3), 'e mais '.(count($erros) - 3).' arquivo(s)'];
        }

        $frases = array_filter([
            $partes === [] ? null : implode('; ', $partes),
            $erros === [] ? null : 'Não importados: '.implode('; ', $erros),
        ]);

        return [
            'type' => match (true) {
                $erros === [] => 'success',
                $partes === [] => 'error',
                default => 'warning',
            },
            'message' => implode('. ', $frases).'.',
        ];
    }
}
