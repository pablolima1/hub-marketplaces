import { Head, Link, router } from '@inertiajs/react';
import { Package, Pencil, Plus, Search, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import ProdutoController from '@/actions/App/Http/Controllers/ProdutoController';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { DataTable } from '@/components/data-table';
import type { DataTableColumn } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { PaginationNav } from '@/components/pagination-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useDebouncedCallback } from '@/hooks/use-debounced-callback';
import type { Paginated, SelectOption } from '@/types';

type Produto = App.Data.ProdutoData;
type Filtros = App.Data.ProdutoFiltrosData;

type Props = {
    produtos: Paginated<Produto>;
    filtros: Filtros;
    statusOptions: SelectOption<App.Enums.ProdutoStatus>[];
};

const TODOS = 'todos';

export default function ProdutosIndex({
    produtos,
    filtros,
    statusOptions,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [excluindo, setExcluindo] = useState<Produto | null>(null);
    const [processando, setProcessando] = useState(false);
    const temFiltros = Boolean(filtros.busca || filtros.status);

    /** Recarrega a listagem com os filtros na query string (volta para a página 1). */
    const aplicarFiltros = (mudancas: Partial<Filtros>) => {
        const proximos = { ...filtros, ...mudancas };

        router.get(
            ProdutoController.index.url({
                query: {
                    busca: proximos.busca || undefined,
                    status: proximos.status ?? undefined,
                    ordenar:
                        proximos.ordenar !== 'nome'
                            ? proximos.ordenar
                            : undefined,
                    direcao:
                        proximos.direcao !== 'asc'
                            ? proximos.direcao
                            : undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const buscarDebounced = useDebouncedCallback((valor: string) =>
        aplicarFiltros({ busca: valor || null }),
    );

    const ordenar = (coluna: string) =>
        aplicarFiltros({
            ordenar: coluna as App.Enums.ProdutoOrdenacao,
            direcao:
                filtros.ordenar === coluna && filtros.direcao === 'asc'
                    ? 'desc'
                    : 'asc',
        });

    const excluir = () => {
        if (!excluindo) {
            return;
        }

        router.visit(ProdutoController.destroy(excluindo.id), {
            preserveScroll: true,
            onStart: () => setProcessando(true),
            onFinish: () => setProcessando(false),
            onSuccess: () => setExcluindo(null),
            onError: (errors) => {
                setExcluindo(null);
                toast.error(
                    errors.produto ?? 'Não foi possível excluir o produto.',
                );
            },
        });
    };

    const statusBadge = (produto: Produto) => (
        <Badge variant={produto.ativo ? 'default' : 'secondary'}>
            {produto.ativo ? 'Ativo' : 'Inativo'}
        </Badge>
    );

    const variacoes = (produto: Produto) =>
        produto.skus_count === 1
            ? '1 variação'
            : `${produto.skus_count} variações`;

    const acoes = (produto: Produto) => (
        <div className="flex justify-end gap-1">
            <Button variant="ghost" size="icon" asChild>
                <Link
                    href={ProdutoController.edit(produto.id)}
                    aria-label={`Editar ${produto.nome}`}
                >
                    <Pencil />
                </Link>
            </Button>
            <Button
                variant="ghost"
                size="icon"
                className="text-destructive hover:text-destructive"
                onClick={() => setExcluindo(produto)}
                aria-label={`Excluir ${produto.nome}`}
            >
                <Trash2 />
            </Button>
        </div>
    );

    const colunas: DataTableColumn<Produto>[] = [
        {
            key: 'nome',
            header: 'Produto',
            sortKey: 'nome',
            cell: (produto) => (
                <div className="flex flex-col">
                    <Link
                        href={ProdutoController.edit(produto.id)}
                        className="font-medium hover:underline"
                    >
                        {produto.nome}
                    </Link>
                    <span className="text-xs text-muted-foreground">
                        {produto.codigos}
                        {produto.skus_count > 3 && '…'}
                    </span>
                </div>
            ),
        },
        {
            key: 'marca',
            header: 'Marca',
            sortKey: 'marca',
            className: 'hidden lg:table-cell',
            cell: (produto) => produto.marca ?? '—',
        },
        {
            key: 'variacoes',
            header: 'Variações',
            className: 'tabular-nums',
            cell: (produto) => produto.skus_count,
        },
        {
            key: 'estoque',
            header: 'Estoque',
            className: 'tabular-nums',
            cell: (produto) => produto.estoque_total,
        },
        { key: 'status', header: 'Status', cell: statusBadge },
        {
            key: 'acoes',
            header: '',
            className: 'w-24 text-right',
            cell: acoes,
        },
    ];

    return (
        <>
            <Head title="Produtos" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Produtos"
                    description="Catálogo de produtos e variações (SKUs)."
                    actions={
                        <Button asChild>
                            <Link href={ProdutoController.create()}>
                                <Plus />
                                Novo produto
                            </Link>
                        </Button>
                    }
                />

                <div className="flex flex-col gap-2 sm:flex-row">
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            inputMode="search"
                            value={busca}
                            onChange={(event) => {
                                setBusca(event.target.value);
                                buscarDebounced(event.target.value);
                            }}
                            placeholder="Buscar por nome, marca, SKU ou GTIN"
                            aria-label="Buscar produtos"
                            className="pl-9"
                        />
                    </div>
                    <Select
                        value={filtros.status ?? TODOS}
                        onValueChange={(value) =>
                            aplicarFiltros({
                                status:
                                    value === TODOS
                                        ? null
                                        : (value as App.Enums.ProdutoStatus),
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-44"
                            aria-label="Filtrar por status"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={TODOS}>
                                Todos os status
                            </SelectItem>
                            {statusOptions.map((option) => (
                                <SelectItem
                                    key={option.value}
                                    value={option.value}
                                >
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    {temFiltros && (
                        <Button
                            variant="ghost"
                            onClick={() => {
                                setBusca('');
                                aplicarFiltros({ busca: null, status: null });
                            }}
                        >
                            <X />
                            Limpar
                        </Button>
                    )}
                </div>

                <DataTable
                    data={produtos.data}
                    columns={colunas}
                    rowKey={(produto) => produto.id}
                    sort={{
                        column: filtros.ordenar,
                        direction: filtros.direcao,
                        onSort: ordenar,
                    }}
                    mobileCard={(produto) => (
                        <Card className="gap-0 py-0">
                            <CardContent className="flex items-start gap-3 p-4">
                                <Link
                                    href={ProdutoController.edit(produto.id)}
                                    className="min-w-0 flex-1 space-y-1"
                                >
                                    <div className="flex items-center gap-2">
                                        <p className="truncate font-medium">
                                            {produto.nome}
                                        </p>
                                        {statusBadge(produto)}
                                    </div>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {produto.codigos}
                                        {produto.skus_count > 3 && '…'}
                                    </p>
                                    <p className="text-sm text-muted-foreground tabular-nums">
                                        {variacoes(produto)} · Estoque:{' '}
                                        {produto.estoque_total}
                                    </p>
                                </Link>
                                {acoes(produto)}
                            </CardContent>
                        </Card>
                    )}
                    empty={
                        temFiltros ? (
                            <EmptyState
                                icon={Search}
                                title="Nenhum produto encontrado"
                                description="Tente outros termos de busca ou limpe os filtros."
                            />
                        ) : (
                            <EmptyState
                                icon={Package}
                                title="Nenhum produto cadastrado"
                                description="Cadastre o primeiro produto para começar."
                                action={
                                    <Button asChild>
                                        <Link href={ProdutoController.create()}>
                                            <Plus />
                                            Novo produto
                                        </Link>
                                    </Button>
                                }
                            />
                        )
                    }
                />

                <PaginationNav meta={produtos.meta} itemLabel="produtos" />
            </div>

            <ConfirmDialog
                open={excluindo !== null}
                onOpenChange={(open) => !open && setExcluindo(null)}
                title="Excluir produto?"
                description={
                    excluindo && (
                        <>
                            <strong>{excluindo.nome}</strong> e as variações
                            dele serão excluídos permanentemente. Produtos com
                            histórico de estoque não podem ser excluídos:
                            inative-os.
                        </>
                    )
                }
                confirmLabel="Excluir"
                variant="destructive"
                processing={processando}
                onConfirm={excluir}
            />
        </>
    );
}

ProdutosIndex.layout = {
    breadcrumbs: [{ title: 'Produtos', href: ProdutoController.index() }],
};
