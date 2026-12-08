<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\ClienteData;
use App\Enums\ClienteStatus;
use App\Http\Requests\ClienteRequest;
use App\Http\Requests\ListClientesRequest;
use App\Models\Cliente;
use App\Models\User;
use App\Services\ClienteService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Controller fino: valida (Form Request) → autoriza (Policy) → chama o Service → responde.
 */
final class ClienteController extends Controller
{
    public function __construct(
        private readonly ClienteService $clienteService,
    ) {}

    public function index(ListClientesRequest $request, #[CurrentUser] User $user): Response
    {
        Gate::authorize('viewAny', Cliente::class);

        $filtros = $request->toData();

        return Inertia::render('clientes/index', [
            'clientes' => ClienteData::collect(
                $this->clienteService->listar($user, $filtros),
                PaginatedDataCollection::class,
            ),
            'filtros' => $filtros,
            'statusOptions' => ClienteStatus::options(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Cliente::class);

        return Inertia::render('clientes/create', [
            'statusOptions' => ClienteStatus::options(),
        ]);
    }

    public function store(ClienteRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        Gate::authorize('create', Cliente::class);

        $this->clienteService->criar($user, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cliente cadastrado.']);

        return to_route('clientes.index');
    }

    public function edit(Cliente $cliente): Response
    {
        Gate::authorize('update', $cliente);

        return Inertia::render('clientes/edit', [
            'cliente' => ClienteData::fromModel($cliente),
            'statusOptions' => ClienteStatus::options(),
        ]);
    }

    public function update(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        Gate::authorize('update', $cliente);

        $this->clienteService->atualizar($cliente, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cliente atualizado.']);

        return to_route('clientes.index');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        Gate::authorize('delete', $cliente);

        $this->clienteService->excluir($cliente);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cliente excluído.']);

        return back();
    }
}
