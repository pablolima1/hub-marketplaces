import { Head, Link, router } from '@inertiajs/react';
import {
    ClipboardCheck,
    EyeOff,
    FileText,
    RefreshCw,
    Upload,
    Search,
    Undo2,
    X,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { ChangeEvent } from 'react';
import { toast } from 'sonner';
import NotaEntradaController from '@/actions/App/Http/Controllers/NotaEntradaController';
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
import { Spinner } from '@/components/ui/spinner';
import { useDebouncedCallback } from '@/hooks/use-debounced-callback';
import { formatCpfCnpj, formatDate, formatMoney } from '@/lib/formatters';
import { edit as editCertificado } from '@/routes/certificado';
import type { Paginated, SelectOption } from '@/types';

type Nota = App.Data.NotaEntradaData;
type Filtros = App.Data.NotaEntradaFiltrosData;
type Situacao = App.Enums.NotaEntradaSituacao;

type Props = {
    notas: Paginated<Nota>;
    filtros: Filtros;
    situacaoOptions: SelectOption<Situacao>[];
    temCertificado: boolean;
};

const TODAS = 'todas';

const BADGE: Record<
    Situacao,
    'default' | 'secondary' | 'outline' | 'destructive'
> = {
    resumo: 'outline',
    disponivel: 'default',
    importada: 'secondary',
    ignorada: 'secondary',
    cancelada: 'destructive',
};

export default function NotasEntradaIndex({
    notas,
    filtros,
    situacaoOptions,
    temCertificado,
}: Props) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [consultando, setConsultando] = useState(false);
    const [importando, setImportando] = useState(false);
    const arquivosRef = useRef<HTMLInputElement>(null);
    const temFiltros = Boolean(filtros.busca || filtros.situacao);

    const aplicarFiltros = (mudancas: Partial<Filtros>) => {
        const proximos = { ...filtros, ...mudancas };

        router.get(
            NotaEntradaController.index.url({
                query: {
                    busca: proximos.busca || undefined,
                    situacao: proximos.situacao ?? undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const buscarDebounced = useDebouncedCallback((valor: string) =>
        aplicarFiltros({ busca: valor || null }),
    );

    const consultarSefaz = () =>
        router.visit(NotaEntradaController.sincronizar(), {
            preserveScroll: true,
            onStart: () => setConsultando(true),
            onFinish: () => setConsultando(false),
        });

    const importarXml = (event: ChangeEvent<HTMLInputElement>) => {
        const arquivos = Array.from(event.target.files ?? []);
        event.target.value = '';

        if (arquivos.length === 0) {
            return;
        }

        router.visit(NotaEntradaController.importar(), {
            data: { arquivos },
            forceFormData: true,
            preserveScroll: true,
            onStart: () => setImportando(true),
            onFinish: () => setImportando(false),
            onError: (erros) =>
                toast.error(
                    Object.values(erros)[0] ??
                        'Não foi possível importar os arquivos.',
                ),
        });
    };

    const situacaoLabel = (situacao: Situacao) =>
        situacaoOptions.find((option) => option.value === situacao)?.label ??
        situacao;

    const situacaoBadge = (nota: Nota) => (
        <Badge variant={BADGE[nota.situacao]}>
            {situacaoLabel(nota.situacao)}
        </Badge>
    );

    const acoes = (nota: Nota) => {
        if (nota.situacao === 'ignorada') {
            return (
                <Button
                    variant="ghost"
                    size="icon"
                    onClick={() =>
                        router.visit(NotaEntradaController.restaurar(nota.id), {
                            preserveScroll: true,
                        })
                    }
                    aria-label={`Restaurar nota ${nota.numero}`}
                    title="Restaurar"
                >
                    <Undo2 />
                </Button>
            );
        }

        if (nota.situacao === 'resumo' || nota.situacao === 'disponivel') {
            return (
                <div className="flex justify-end gap-1">
                    {nota.situacao === 'disponivel' && (
                        <Button variant="ghost" size="icon" asChild>
                            <Link
                                href={NotaEntradaController.conferir(nota.id)}
                                aria-label={`Conferir nota ${nota.numero}`}
                                title="Conferir e receber no estoque"
                            >
                                <ClipboardCheck />
                            </Link>
                        </Button>
                    )}
                    <Button
                        variant="ghost"
                        size="icon"
                        onClick={() =>
                            router.visit(
                                NotaEntradaController.ignorar(nota.id),
                                {
                                    preserveScroll: true,
                                },
                            )
                        }
                        aria-label={`Ignorar nota ${nota.numero}`}
                        title="Ignorar (não é compra de mercadoria)"
                    >
                        <EyeOff />
                    </Button>
                </div>
            );
        }

        return null;
    };

    const colunas: DataTableColumn<Nota>[] = [
        {
            key: 'emitente',
            header: 'Fornecedor',
            cell: (nota) => (
                <div className="flex flex-col">
                    <span className="font-medium">{nota.emitente_nome}</span>
                    <span className="text-xs text-muted-foreground tabular-nums">
                        {formatCpfCnpj(nota.emitente_cnpj)}
                    </span>
                </div>
            ),
        },
        {
            key: 'numero',
            header: 'Nota',
            className: 'tabular-nums',
            cell: (nota) => `${nota.numero} / ${nota.serie}`,
        },
        {
            key: 'emissao',
            header: 'Emissão',
            className: 'hidden tabular-nums lg:table-cell',
            cell: (nota) => formatDate(nota.emitida_em),
        },
        {
            key: 'valor',
            header: 'Valor',
            className: 'text-right tabular-nums',
            cell: (nota) => formatMoney(nota.valor_total),
        },
        { key: 'situacao', header: 'Situação', cell: situacaoBadge },
        {
            key: 'acoes',
            header: '',
            className: 'w-24 text-right',
            cell: acoes,
        },
    ];

    return (
        <>
            <Head title="Notas de entrada" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Notas de entrada"
                    description="NF-e de compra emitidas para o seu CNPJ, buscadas automaticamente na SEFAZ ou importadas do XML."
                    actions={
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <input
                                ref={arquivosRef}
                                type="file"
                                accept=".xml,text/xml,application/xml"
                                multiple
                                hidden
                                onChange={importarXml}
                                data-test="arquivos-xml"
                            />
                            <Button
                                variant="outline"
                                onClick={() => arquivosRef.current?.click()}
                                disabled={importando}
                            >
                                {importando ? <Spinner /> : <Upload />}
                                Importar XML
                            </Button>
                            {temCertificado && (
                                <Button
                                    variant="outline"
                                    onClick={consultarSefaz}
                                    disabled={consultando}
                                >
                                    {consultando ? <Spinner /> : <RefreshCw />}
                                    Consultar SEFAZ
                                </Button>
                            )}
                        </div>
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
                            placeholder="Buscar por fornecedor, CNPJ, número ou chave"
                            aria-label="Buscar notas"
                            className="pl-9"
                        />
                    </div>
                    <Select
                        value={filtros.situacao ?? TODAS}
                        onValueChange={(value) =>
                            aplicarFiltros({
                                situacao:
                                    value === TODAS
                                        ? null
                                        : (value as Situacao),
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-48"
                            aria-label="Filtrar por situação"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={TODAS}>
                                Todas as situações
                            </SelectItem>
                            {situacaoOptions.map((option) => (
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
                                aplicarFiltros({ busca: null, situacao: null });
                            }}
                        >
                            <X />
                            Limpar
                        </Button>
                    )}
                </div>

                <DataTable
                    data={notas.data}
                    columns={colunas}
                    rowKey={(nota) => nota.id}
                    mobileCard={(nota) => (
                        <Card className="gap-0 py-0">
                            <CardContent className="flex items-start gap-3 p-4">
                                <div className="min-w-0 flex-1 space-y-1">
                                    <div className="flex items-center gap-2">
                                        <p className="truncate font-medium">
                                            {nota.emitente_nome}
                                        </p>
                                        {situacaoBadge(nota)}
                                    </div>
                                    <p className="text-sm text-muted-foreground tabular-nums">
                                        NF {nota.numero} ·{' '}
                                        {formatDate(nota.emitida_em)} ·{' '}
                                        {formatMoney(nota.valor_total)}
                                    </p>
                                </div>
                                {acoes(nota)}
                            </CardContent>
                        </Card>
                    )}
                    empty={
                        !temCertificado ? (
                            <EmptyState
                                icon={FileText}
                                title="Cadastre o certificado digital"
                                description="Com o certificado A1 da empresa, o hub busca na SEFAZ as notas de compra emitidas para o seu CNPJ. Você também pode importar o XML das notas pelo botão acima."
                                action={
                                    <Button asChild>
                                        <Link href={editCertificado()}>
                                            Cadastrar certificado
                                        </Link>
                                    </Button>
                                }
                            />
                        ) : temFiltros ? (
                            <EmptyState
                                icon={Search}
                                title="Nenhuma nota encontrada"
                                description="Tente outros termos de busca ou limpe os filtros."
                            />
                        ) : (
                            <EmptyState
                                icon={FileText}
                                title="Nenhuma nota ainda"
                                description="As notas aparecem aqui conforme a SEFAZ as disponibiliza. A consulta automática roda a cada hora."
                            />
                        )
                    }
                />

                <PaginationNav meta={notas.meta} itemLabel="notas" />
            </div>
        </>
    );
}

NotasEntradaIndex.layout = {
    breadcrumbs: [
        { title: 'Notas de entrada', href: NotaEntradaController.index() },
    ],
};
