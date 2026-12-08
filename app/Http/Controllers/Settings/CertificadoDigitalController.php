<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Data\CertificadoDigitalData;
use App\Enums\Uf;
use App\Http\Controllers\Controller;
use App\Http\Requests\CertificadoDigitalRequest;
use App\Models\CertificadoDigital;
use App\Repositories\Contracts\CertificadoDigitalRepositoryInterface;
use App\Services\CertificadoDigitalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Certificado digital A1 da empresa (Configurações → Certificado digital).
 */
final class CertificadoDigitalController extends Controller
{
    public function __construct(
        private readonly CertificadoDigitalService $certificadoService,
        private readonly CertificadoDigitalRepositoryInterface $certificadoRepository,
    ) {}

    public function edit(): Response
    {
        Gate::authorize('viewAny', CertificadoDigital::class);

        $certificado = $this->certificadoService->atual();

        return Inertia::render('settings/certificado', [
            'certificado' => $certificado === null
                ? null
                : CertificadoDigitalData::fromModels($certificado, $this->certificadoRepository->sincronizacaoFor($certificado->cnpj)),
            'ufs' => array_map(fn (Uf $uf): string => $uf->value, Uf::cases()),
        ]);
    }

    public function update(CertificadoDigitalRequest $request): RedirectResponse
    {
        Gate::authorize('update', CertificadoDigital::class);

        $this->certificadoService->salvar($request->conteudo(), $request->senha(), $request->uf());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Certificado digital salvo.']);

        return to_route('certificado.edit');
    }

    public function destroy(): RedirectResponse
    {
        Gate::authorize('update', CertificadoDigital::class);

        $this->certificadoService->remover();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Certificado digital removido.']);

        return to_route('certificado.edit');
    }
}
