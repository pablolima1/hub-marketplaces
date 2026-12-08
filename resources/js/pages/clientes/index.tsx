import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2, UserRound, X } from 'lucide-react';
import { useState } from 'react';
import ClienteController from '@/actions/App/Http/Controllers/ClienteController';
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
import { formatCpfCnpj, formatTelefone } from '@/lib/formatters';
import type { Paginated, SelectOption } from '@/types';

type Cliente = App.Data.ClienteData;
type Filtros = App.Data.ClienteFiltrosData;

type Props = {
    clientes: Paginated<Cliente>;
    filtros: Filtros;
    statusOptions: SelectOption<App.Enums.ClienteStatus>[];
};

const TODOS = 'todos';

export default function ClientesIndex({
    clientes,
    filtros,
    statusOptions,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [excluindo, setExcluindo] = useState<Cliente | null>(null);
    const [processando, setProcessando] = useState(false);
    const temFiltros = Boolean(filtros.busca || filtros.status);

    /** Recarrega a listagem com os filtros na query string (volta para a página 1). */
    const aplicarFiltros = (mudancas: Partial<Filtros>) => {
        const proximos = { ...filtros, ...mudancas };

        router.get(
            ClienteController.index.url({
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
            ordenar: coluna as App.Enums.ClienteOrdenacao,
            direcao:
                filtros.ordenar === coluna && filtros.direcao === 'asc'
                    ? 'desc'
                    : 'asc',
        });

    const excluir = () => {
        if (!excluindo) {
            return;
        }

        router.visit(ClienteController.destroy(excluindo.id), {
            preserveScroll: true,
            onStart: () => setProcessando(true),
            onFinish: () => setProcessando(false),
            onSuccess: () => setExcluindo(null),
        });
    };

    const statusLabel = (status: App.Enums.ClienteStatus) =>
        statusOptions.find((option) => option.value === status)?.label ??
        status;

    const statusBadge = (cliente: Cliente) => (
        <Badge variant={cliente.status === 'ativo' ? 'default' : 'secondary'}>
            {statusLabel(cliente.status)}
        </Badge>
    );

    const acoes = (cliente: Cliente) => (
        <div className="flex justify-end gap-1">
            <Button variant="ghost" size="icon" asChild>
                <Link
                    href={ClienteController.edit(cliente.id)}
                    aria-label={`Editar ${cliente.nome}`}
                >
                    <Pencil />
                </Link>
            </Button>
            <Button
                variant="ghost"
                size="icon"
                className="text-destructive hover:text-destructive"
                onClick={() => setExcluindo(cliente)}
                aria-label={`Excluir ${cliente.nome}`}
            >
                <Trash2 />
            </Button>
        </div>
    );

    const colunas: DataTableColumn<Cliente>[] = [
        {
            key: 'nome',
            header: 'Nome',
            sortKey: 'nome',
            cell: (cliente) => (
                <Link
                    href={ClienteController.edit(cliente.id)}
                    className="font-medium hover:underline"
                >
                    {cliente.nome}
                </Link>
            ),
        },
        {
            key: 'cpf_cnpj',
            header: 'CPF/CNPJ',
            className: 'tabular-nums',
            cell: (cliente) => formatCpfCnpj(cliente.cpf_cnpj),
        },
        {
            key: 'contato',
            header: 'Contato',
            className: 'hidden lg:table-cell',
            cell: (cliente) => (
                <div className="flex flex-col">
                    <span>{formatTelefone(cliente.telefone)}</span>
                    <span className="text-xs text-muted-foreground">
                        {cliente.email}
                    </span>
                </div>
            ),
        },
        {
            key: 'cidade',
            header: 'Cidade',
            sortKey: 'cidade',
            className: 'hidden xl:table-cell',
            cell: (cliente) =>
                cliente.cidade
                    ? `${cliente.cidade}${cliente.uf ? `/${cliente.uf}` : ''}`
                    : '—',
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
            <Head title="Clientes" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Clientes"
                    description="Cadastre e gerencie seus clientes."
                    actions={
                        <Button asChild>
                            <Link href={ClienteController.create()}>
                                <Plus />
                                Novo cliente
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
                            placeholder="Buscar por nome, e-mail, CPF/CNPJ ou telefone"
                            aria-label="Buscar clientes"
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
                                        : (value as App.Enums.ClienteStatus),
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
                    data={clientes.data}
                    columns={colunas}
                    rowKey={(cliente) => cliente.id}
                    sort={{
                        column: filtros.ordenar,
                        direction: filtros.direcao,
                        onSort: ordenar,
                    }}
                    mobileCard={(cliente) => (
                        <Card className="gap-0 py-0">
                            <CardContent className="flex items-start gap-3 p-4">
                                <Link
                                    href={ClienteController.edit(cliente.id)}
                                    className="min-w-0 flex-1 space-y-1"
                                >
                                    <div className="flex items-center gap-2">
                                        <p className="truncate font-medium">
                                            {cliente.nome}
                                        </p>
                                        {statusBadge(cliente)}
                                    </div>
                                    <p className="text-sm text-muted-foreground tabular-nums">
                                        {formatCpfCnpj(cliente.cpf_cnpj)}
                                    </p>
                                    {(cliente.telefone || cliente.cidade) && (
                                        <p className="truncate text-sm text-muted-foreground">
                                            {[
                                                formatTelefone(
                                                    cliente.telefone,
                                                ),
                                                cliente.cidade,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    )}
                                </Link>
                                {acoes(cliente)}
                            </CardContent>
                        </Card>
                    )}
                    empty={
                        temFiltros ? (
                            <EmptyState
                                icon={Search}
                                title="Nenhum cliente encontrado"
                                description="Tente outros termos de busca ou limpe os filtros."
                            />
                        ) : (
                            <EmptyState
                                icon={UserRound}
                                title="Nenhum cliente cadastrado"
                                description="Cadastre o primeiro cliente para começar."
                                action={
                                    <Button asChild>
                                        <Link href={ClienteController.create()}>
                                            <Plus />
                                            Novo cliente
                                        </Link>
                                    </Button>
                                }
                            />
                        )
                    }
                />

                <PaginationNav meta={clientes.meta} itemLabel="clientes" />
            </div>

            <ConfirmDialog
                open={excluindo !== null}
                onOpenChange={(open) => !open && setExcluindo(null)}
                title="Excluir cliente?"
                description={
                    excluindo && (
                        <>
                            <strong>{excluindo.nome}</strong> será excluído
                            permanentemente. Esta ação não pode ser desfeita.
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

ClientesIndex.layout = {
    breadcrumbs: [{ title: 'Clientes', href: ClienteController.index() }],
};
