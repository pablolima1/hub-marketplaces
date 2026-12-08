<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\ProdutoData;
use App\Data\ProdutoDetalheData;
use App\Enums\ProdutoStatus;
use App\Http\Requests\ListProdutosRequest;
use App\Http\Requests\ProdutoRequest;
use App\Models\Produto;
use App\Services\ProdutoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Controller fino: valida (Form Request) → autoriza (Policy) → chama o Service → responde.
 */
final class ProdutoController extends Controller
{
    public function __construct(
        private readonly ProdutoService $produtoService,
    ) {}

    public function index(ListProdutosRequest $request): Response
    {
        Gate::authorize('viewAny', Produto::class);

        $filtros = $request->toData();

        return Inertia::render('produtos/index', [
            'produtos' => ProdutoData::collect(
                $this->produtoService->listar($filtros),
                PaginatedDataCollection::class,
            ),
            'filtros' => $filtros,
            'statusOptions' => ProdutoStatus::options(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Produto::class);

        return Inertia::render('produtos/create');
    }

    public function store(ProdutoRequest $request): RedirectResponse
    {
        Gate::authorize('create', Produto::class);

        $this->produtoService->criar($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produto cadastrado.']);

        return to_route('produtos.index');
    }

    public function edit(Produto $produto): Response
    {
        Gate::authorize('update', $produto);

        return Inertia::render('produtos/edit', [
            'produto' => ProdutoDetalheData::fromModel($this->produtoService->carregarParaEdicao($produto)),
        ]);
    }

    public function update(ProdutoRequest $request, Produto $produto): RedirectResponse
    {
        Gate::authorize('update', $produto);

        $this->produtoService->atualizar($produto, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produto atualizado.']);

        return to_route('produtos.index');
    }

    public function destroy(Produto $produto): RedirectResponse
    {
        Gate::authorize('delete', $produto);

        $this->produtoService->excluir($produto);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produto excluído.']);

        return back();
    }
}
