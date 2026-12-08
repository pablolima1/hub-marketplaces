<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\SkuOpcaoData;
use App\Http\Requests\BuscarSkusRequest;
use App\Models\Sku;
use App\Services\KitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Busca JSON de SKUs simples para escolher componentes de kit (usada com useHttp no front).
 */
final class SkuBuscaController extends Controller
{
    public function __invoke(BuscarSkusRequest $request, KitService $kitService): JsonResponse
    {
        Gate::authorize('viewAny', Sku::class);

        return response()->json(SkuOpcaoData::collect($kitService->buscarComponentes($request->busca())));
    }
}
