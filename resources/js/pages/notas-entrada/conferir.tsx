import { Head, Link, setLayoutProps, useForm } from '@inertiajs/react';
import { PackageCheck, Pencil } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import NotaEntradaController from '@/actions/App/Http/Controllers/NotaEntradaController';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { SkuPicker } from '@/components/sku-picker';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    custoPorUnidade,
    formatQuantidade,
    unidadesDoItem,
} from '@/lib/conferencia';
import {
    formatCpfCnpj,
    formatDate,
    formatMoney,
    onlyDigits,
} from '@/lib/formatters';

type Props = {
    conferencia: App.Data.NotaConferenciaData;
};

type SkuOpcao = App.Data.SkuOpcaoData;
type Item = App.Data.NotaItemConferenciaData;

const SUGESTAO: Record<string, string> = {
    memoria: 'Ligado em nota anterior',
    gtin: 'Encontrado pelo GTIN',
};

export default function NotasEntradaConferir({ conferencia }: Props) {
    const { nota, itens } = conferencia;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Notas de entrada', href: NotaEntradaController.index() },
            {
                title: `NF ${nota.numero}`,
                href: NotaEntradaController.conferir(nota.id),
            },
        ],
    });

    const form = useForm<App.Data.RecebimentoNotaFormData>({
        itens: itens.map((item) => ({
            numero: item.numero,
            sku_id: item.sku?.id ?? null,
            fator: item.fator,
            ignorar: false,
        })),
    });
    const errors: Partial<Record<string, string>> = form.errors;

    // SKU escolhido em cada item (para exibir código e descrição) e itens com a busca aberta.
    const [skus, setSkus] = useState<Record<number, SkuOpcao | null>>(() =>
        Object.fromEntries(itens.map((item) => [item.numero, item.sku])),
    );
    const [trocando, setTrocando] = useState<Record<number, boolean>>({});

    const atualizar = (
        index: number,
        mudancas: Partial<App.Data.RecebimentoItemFormData>,
    ) =>
        form.setData(
            'itens',
            form.data.itens.map((item, i) =>
                i === index ? { ...item, ...mudancas } : item,
            ),
        );

    const escolherSku = (index: number, item: Item, sku: SkuOpcao) => {
        setSkus({ ...skus, [item.numero]: sku });
        setTrocando({ ...trocando, [item.numero]: false });
        atualizar(index, { sku_id: sku.id });
    };

    const recebidos = form.data.itens.filter((item) => !item.ignorar).length;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.submit(NotaEntradaController.receber(nota.id), {
            preserveScroll: true,
            onError: (erros) =>
                toast.error(
                    erros.nota ?? erros.itens ?? 'Confira os itens destacados.',
                ),
        });
    };

    return (
        <>
            <Head title={`Conferir NF ${nota.numero}`} />
            <form
                onSubmit={submit}
                noValidate
                className="mx-auto flex w-full max-w-4xl flex-col gap-4 p-4 md:gap-6 md:p-6"
            >
                <PageHeader
                    title={`Conferir NF ${nota.numero}`}
                    description={`${nota.emitente_nome} · ${formatCpfCnpj(nota.emitente_cnpj)} · ${formatDate(nota.emitida_em)} · ${formatMoney(nota.valor_total)}`}
                />

                <p className="text-sm text-muted-foreground">
                    Ligue cada item da nota a um SKU do catálogo. O fator
                    converte a unidade da nota em unidades do SKU (ex.: 1 CX =
                    12). O hub lembra a ligação nas próximas notas deste
                    fornecedor.
                </p>

                <ul className="flex flex-col gap-3">
                    {itens.map((item, index) => {
                        const decisao = form.data.itens[index];
                        const sku = skus[item.numero];
                        const unidades = unidadesDoItem(
                            item.quantidade,
                            decisao.fator,
                        );
                        const buscaAberta = trocando[item.numero] || !sku;
                        const erroSku = errors[`itens.${index}.sku_id`];
                        const erroFator = errors[`itens.${index}.fator`];

                        return (
                            <li key={item.numero}>
                                <Card
                                    className={
                                        decisao.ignorar
                                            ? 'gap-0 py-0 opacity-60'
                                            : 'gap-0 py-0'
                                    }
                                >
                                    <CardContent className="space-y-3 p-4">
                                        <div className="space-y-1">
                                            <p className="font-medium">
                                                {item.descricao}
                                            </p>
                                            <p className="text-sm text-muted-foreground tabular-nums">
                                                Cód. {item.codigo}
                                                {item.gtin &&
                                                    ` · GTIN ${item.gtin}`}{' '}
                                                ·{' '}
                                                {formatQuantidade(
                                                    item.quantidade,
                                                )}{' '}
                                                {item.unidade} ·{' '}
                                                {formatMoney(item.custo_total)}
                                            </p>
                                            {item.sugestao &&
                                                sku?.id === item.sku?.id && (
                                                    <Badge variant="secondary">
                                                        {SUGESTAO[
                                                            item.sugestao
                                                        ] ?? item.sugestao}
                                                    </Badge>
                                                )}
                                        </div>

                                        {!decisao.ignorar && (
                                            <>
                                                {sku && !buscaAberta ? (
                                                    <div className="flex items-center gap-3 rounded-lg border p-3">
                                                        <div className="min-w-0 flex-1">
                                                            <p className="truncate text-sm font-medium">
                                                                {sku.codigo}
                                                            </p>
                                                            <p className="truncate text-xs text-muted-foreground">
                                                                {sku.descricao}{' '}
                                                                · Disponível:{' '}
                                                                {sku.disponivel}
                                                            </p>
                                                        </div>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            onClick={() =>
                                                                setTrocando({
                                                                    ...trocando,
                                                                    [item.numero]: true,
                                                                })
                                                            }
                                                            aria-label={`Trocar o SKU do item ${item.numero}`}
                                                        >
                                                            <Pencil />
                                                        </Button>
                                                    </div>
                                                ) : (
                                                    <SkuPicker
                                                        id={`item-${item.numero}-sku`}
                                                        excluir={[]}
                                                        onSelect={(escolhido) =>
                                                            escolherSku(
                                                                index,
                                                                item,
                                                                escolhido,
                                                            )
                                                        }
                                                        aria-invalid={
                                                            erroSku
                                                                ? true
                                                                : undefined
                                                        }
                                                    />
                                                )}
                                                <InputError message={erroSku} />

                                                <div className="flex flex-wrap items-end gap-3">
                                                    <div className="grid gap-2">
                                                        <Label
                                                            htmlFor={`item-${item.numero}-fator`}
                                                        >
                                                            Unidades por{' '}
                                                            {item.unidade}
                                                        </Label>
                                                        <Input
                                                            id={`item-${item.numero}-fator`}
                                                            inputMode="numeric"
                                                            className="w-24 tabular-nums"
                                                            value={
                                                                decisao.fator
                                                            }
                                                            onChange={(event) =>
                                                                atualizar(
                                                                    index,
                                                                    {
                                                                        fator: Number(
                                                                            onlyDigits(
                                                                                event
                                                                                    .target
                                                                                    .value,
                                                                            ) ||
                                                                                1,
                                                                        ),
                                                                    },
                                                                )
                                                            }
                                                            aria-invalid={
                                                                erroFator ||
                                                                unidades ===
                                                                    null
                                                                    ? true
                                                                    : undefined
                                                            }
                                                        />
                                                    </div>
                                                    <p className="min-h-11 flex-1 content-center text-sm tabular-nums">
                                                        {unidades === null ? (
                                                            <span className="text-destructive">
                                                                Quantidade
                                                                fracionada:
                                                                ajuste o fator
                                                            </span>
                                                        ) : (
                                                            <>
                                                                ={' '}
                                                                <strong>
                                                                    {unidades}{' '}
                                                                    un.
                                                                </strong>{' '}
                                                                a{' '}
                                                                {formatMoney(
                                                                    custoPorUnidade(
                                                                        item.custo_total,
                                                                        unidades,
                                                                    ),
                                                                )}{' '}
                                                                cada
                                                            </>
                                                        )}
                                                    </p>
                                                </div>
                                                <InputError
                                                    message={erroFator}
                                                />
                                            </>
                                        )}

                                        <label
                                            htmlFor={`item-${item.numero}-ignorar`}
                                            className="flex min-h-11 cursor-pointer items-center gap-3 text-sm"
                                        >
                                            <Checkbox
                                                id={`item-${item.numero}-ignorar`}
                                                checked={decisao.ignorar}
                                                onCheckedChange={(value) =>
                                                    atualizar(index, {
                                                        ignorar: value === true,
                                                    })
                                                }
                                            />
                                            Não entra no estoque (brinde,
                                            material de uso próprio...)
                                        </label>
                                    </CardContent>
                                </Card>
                            </li>
                        );
                    })}
                </ul>

                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                    <Button variant="outline" asChild>
                        <Link href={NotaEntradaController.index()}>Voltar</Link>
                    </Button>
                    <Button
                        type="submit"
                        disabled={form.processing || recebidos === 0}
                        data-test="receber-nota"
                    >
                        {form.processing ? <Spinner /> : <PackageCheck />}
                        Receber {recebidos} {recebidos === 1 ? 'item' : 'itens'}{' '}
                        no estoque
                    </Button>
                </div>
            </form>
        </>
    );
}
