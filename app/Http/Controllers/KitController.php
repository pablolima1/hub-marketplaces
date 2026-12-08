<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\KitData;
use App\Enums\ProdutoStatus;
use App\Http\Requests\KitRequest;
use App\Http\Requests\ListKitsRequest;
use App\Models\Sku;
use App\Services\KitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Controller fino: valida (Form Request) → autoriza (Policy) → chama o Service → responde.
 * O parâmetro {kit} só resolve SKUs marcados como kit (binding no AppServiceProvider).
 */
final class KitController extends Controller
{
    public function __construct(
        private readonly KitService $kitService,
    ) {}

    public function index(ListKitsRequest $request): Response
    {
        Gate::authorize('viewAny', Sku::class);

        $filtros = $request->toData();

        return Inertia::render('kits/index', [
            'kits' => KitData::collect($this->kitService->listar($filtros), PaginatedDataCollection::class),
            'filtros' => $filtros,
            'statusOptions' => ProdutoStatus::options(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Sku::class);

        return Inertia::render('kits/create');
    }

    public function store(KitRequest $request): RedirectResponse
    {
        Gate::authorize('create', Sku::class);

        $this->kitService->criar($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kit cadastrado.']);

        return to_route('kits.index');
    }

    public function edit(Sku $kit): Response
    {
        Gate::authorize('update', $kit);

        return Inertia::render('kits/edit', [
            'kit' => $this->kitService->detalhar($kit),
        ]);
    }

    public function update(KitRequest $request, Sku $kit): RedirectResponse
    {
        Gate::authorize('update', $kit);

        $this->kitService->atualizar($kit, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kit atualizado.']);

        return to_route('kits.index');
    }

    public function destroy(Sku $kit): RedirectResponse
    {
        Gate::authorize('delete', $kit);

        $this->kitService->excluir($kit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kit excluído.']);

        return back();
    }
}
