import { Head, Link, router } from '@inertiajs/react';
import { Boxes, Pencil, Plus, Search, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import KitController from '@/actions/App/Http/Controllers/KitController';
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
import { formatMoney } from '@/lib/formatters';
import type { Paginated, SelectOption } from '@/types';

type Kit = App.Data.KitData;
type Filtros = App.Data.KitFiltrosData;

type Props = {
    kits: Paginated<Kit>;
    filtros: Filtros;
    statusOptions: SelectOption<App.Enums.ProdutoStatus>[];
};

const TODOS = 'todos';

export default function KitsIndex({ kits, filtros, statusOptions }: Props) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [excluindo, setExcluindo] = useState<Kit | null>(null);
    const [processando, setProcessando] = useState(false);
    const temFiltros = Boolean(filtros.busca || filtros.status);

    /** Recarrega a listagem com os filtros na query string (volta para a página 1). */
    const aplicarFiltros = (mudancas: Partial<Filtros>) => {
        const proximos = { ...filtros, ...mudancas };

        router.get(
            KitController.index.url({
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
            ordenar: coluna as App.Enums.KitOrdenacao,
            direcao:
                filtros.ordenar === coluna && filtros.direcao === 'asc'
                    ? 'desc'
                    : 'asc',
        });

    const excluir = () => {
        if (!excluindo) {
            return;
        }

        router.visit(KitController.destroy(excluindo.id), {
            preserveScroll: true,
            onStart: () => setProcessando(true),
            onFinish: () => setProcessando(false),
            onSuccess: () => setExcluindo(null),
        });
    };

    const statusBadge = (kit: Kit) => (
        <Badge variant={kit.ativo ? 'default' : 'secondary'}>
            {kit.ativo ? 'Ativo' : 'Inativo'}
        </Badge>
    );

    const acoes = (kit: Kit) => (
        <div className="flex justify-end gap-1">
            <Button variant="ghost" size="icon" asChild>
                <Link
                    href={KitController.edit(kit.id)}
                    aria-label={`Editar ${kit.nome}`}
                >
                    <Pencil />
                </Link>
            </Button>
            <Button
                variant="ghost"
                size="icon"
                className="text-destructive hover:text-destructive"
                onClick={() => setExcluindo(kit)}
                aria-label={`Excluir ${kit.nome}`}
            >
                <Trash2 />
            </Button>
        </div>
    );

    const colunas: DataTableColumn<Kit>[] = [
        {
            key: 'nome',
            header: 'Kit',
            sortKey: 'nome',
            cell: (kit) => (
                <div className="flex flex-col">
                    <Link
                        href={KitController.edit(kit.id)}
                        className="font-medium hover:underline"
                    >
                        {kit.nome}
                    </Link>
                    <span className="text-xs text-muted-foreground">
                        {kit.codigo}
                    </span>
                </div>
            ),
        },
        {
            key: 'composicao',
            header: 'Composição',
            className: 'hidden max-w-72 truncate lg:table-cell',
            cell: (kit) => kit.composicao,
        },
        {
            key: 'custo',
            header: 'Custo',
            className: 'tabular-nums',
            cell: (kit) => formatMoney(kit.custo),
        },
        {
            key: 'preco',
            header: 'Preço ref.',
            className: 'hidden tabular-nums xl:table-cell',
            cell: (kit) =>
                kit.preco_referencia === null
                    ? '—'
                    : formatMoney(kit.preco_referencia),
        },
        {
            key: 'disponivel',
            header: 'Disponível',
            className: 'tabular-nums',
            cell: (kit) => kit.disponivel,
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
            <Head title="Kits" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Kits"
                    description="Kits montados a partir dos SKUs do catálogo. O estoque vem dos componentes."
                    actions={
                        <Button asChild>
                            <Link href={KitController.create()}>
                                <Plus />
                                Novo kit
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
                            placeholder="Buscar por nome, código do kit ou de um componente"
                            aria-label="Buscar kits"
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
                    data={kits.data}
                    columns={colunas}
                    rowKey={(kit) => kit.id}
                    sort={{
                        column: filtros.ordenar,
                        direction: filtros.direcao,
                        onSort: ordenar,
                    }}
                    mobileCard={(kit) => (
                        <Card className="gap-0 py-0">
                            <CardContent className="flex items-start gap-3 p-4">
                                <Link
                                    href={KitController.edit(kit.id)}
                                    className="min-w-0 flex-1 space-y-1"
                                >
                                    <div className="flex items-center gap-2">
                                        <p className="truncate font-medium">
                                            {kit.nome}
                                        </p>
                                        {statusBadge(kit)}
                                    </div>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {kit.codigo} · {kit.composicao}
                                    </p>
                                    <p className="text-sm text-muted-foreground tabular-nums">
                                        Custo: {formatMoney(kit.custo)} ·
                                        Disponível: {kit.disponivel}
                                    </p>
                                </Link>
                                {acoes(kit)}
                            </CardContent>
                        </Card>
                    )}
                    empty={
                        temFiltros ? (
                            <EmptyState
                                icon={Search}
                                title="Nenhum kit encontrado"
                                description="Tente outros termos de busca ou limpe os filtros."
                            />
                        ) : (
                            <EmptyState
                                icon={Boxes}
                                title="Nenhum kit cadastrado"
                                description="Monte o primeiro kit com os SKUs do catálogo."
                                action={
                                    <Button asChild>
                                        <Link href={KitController.create()}>
                                            <Plus />
                                            Novo kit
                                        </Link>
                                    </Button>
                                }
                            />
                        )
                    }
                />

                <PaginationNav meta={kits.meta} itemLabel="kits" />
            </div>

            <ConfirmDialog
                open={excluindo !== null}
                onOpenChange={(open) => !open && setExcluindo(null)}
                title="Excluir kit?"
                description={
                    excluindo && (
                        <>
                            O kit <strong>{excluindo.nome}</strong> será
                            excluído. Os componentes e o estoque deles não são
                            alterados.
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

KitsIndex.layout = {
    breadcrumbs: [{ title: 'Kits', href: KitController.index() }],
};
