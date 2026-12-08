import { Link, useForm } from '@inertiajs/react';
import { Minus, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import KitController from '@/actions/App/Http/Controllers/KitController';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { SkuPicker } from '@/components/kits/sku-picker';
import { MoneyInput } from '@/components/money-input';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatMoney, onlyDigits } from '@/lib/formatters';
import { custoDoKit, kitsDisponiveis } from '@/lib/kits';

type KitFormData = App.Data.KitFormData;
type SkuOpcao = App.Data.SkuOpcaoData;

type Props = {
    /** Kit em edição; ausente no cadastro. */
    kit?: App.Data.KitDetalheData;
};

const DIMENSOES = [
    ['altura_cm', 'Altura (cm)'],
    ['largura_cm', 'Largura (cm)'],
    ['comprimento_cm', 'Comprimento (cm)'],
] as const;

function initialData(kit?: App.Data.KitDetalheData): KitFormData {
    return {
        nome: kit?.nome ?? '',
        descricao: kit?.descricao ?? null,
        codigo: kit?.codigo ?? '',
        gtin: kit?.gtin ?? null,
        preco_referencia: kit?.preco_referencia ?? null,
        peso_gramas: kit?.peso_gramas ?? null,
        altura_cm: kit?.altura_cm ?? null,
        largura_cm: kit?.largura_cm ?? null,
        comprimento_cm: kit?.comprimento_cm ?? null,
        ativo: kit?.ativo ?? true,
        componentes:
            kit?.componentes.map((componente) => ({
                sku_id: componente.sku.id,
                quantidade: componente.quantidade,
            })) ?? [],
    };
}

/**
 * Formulário de cadastro/edição de kit (usado por pages/kits/create e edit).
 * O custo e o disponível são prévias calculadas com os dados dos componentes.
 */
export function KitForm({ kit }: Props) {
    const form = useForm<KitFormData>(initialData(kit));
    const errors: Partial<Record<string, string>> = form.errors;

    // Dados de exibição dos SKUs escolhidos (código, descrição, custo, disponível).
    const [skus, setSkus] = useState<Record<number, SkuOpcao>>(() =>
        Object.fromEntries(
            kit?.componentes.map((componente) => [
                componente.sku.id,
                componente.sku,
            ]) ?? [],
        ),
    );

    const componentes = form.data.componentes.flatMap((componente) => {
        const sku = skus[componente.sku_id];

        return sku
            ? [
                  {
                      ...componente,
                      custo_medio: sku.custo_medio,
                      disponivel: sku.disponivel,
                  },
              ]
            : [];
    });
    const custo = custoDoKit(componentes);
    const margem =
        form.data.preco_referencia !== null
            ? form.data.preco_referencia - custo
            : null;

    const adicionar = (sku: SkuOpcao) => {
        setSkus({ ...skus, [sku.id]: sku });
        form.setData('componentes', [
            ...form.data.componentes,
            { sku_id: sku.id, quantidade: 1 },
        ]);
    };

    const setQuantidade = (index: number, quantidade: number) =>
        form.setData(
            'componentes',
            form.data.componentes.map((componente, i) =>
                i === index
                    ? { ...componente, quantidade: Math.max(1, quantidade) }
                    : componente,
            ),
        );

    const remover = (index: number) =>
        form.setData(
            'componentes',
            form.data.componentes.filter((_, i) => i !== index),
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.submit(
            kit ? KitController.update(kit.id) : KitController.store(),
            {
                preserveScroll: true,
                onError: () => toast.error('Verifique os campos destacados.'),
            },
        );
    };

    return (
        <form onSubmit={submit} className="space-y-6" noValidate>
            <Card>
                <CardHeader>
                    <CardTitle>Dados do kit</CardTitle>
                    <CardDescription>
                        O kit não tem estoque próprio: ao vender, o estoque dos
                        componentes é baixado.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-6">
                    <FormField
                        id="nome"
                        label="Nome"
                        error={form.errors.nome}
                        required
                        className="md:col-span-6"
                    >
                        <Input
                            id="nome"
                            value={form.data.nome}
                            onChange={(event) =>
                                form.setData('nome', event.target.value)
                            }
                            placeholder="Ex.: Kit 3 camisetas"
                            aria-invalid={form.errors.nome ? true : undefined}
                            autoFocus={!kit}
                            required
                        />
                    </FormField>

                    <FormField
                        id="codigo"
                        label="Código (SKU)"
                        error={form.errors.codigo}
                        required
                        className="md:col-span-2"
                    >
                        <Input
                            id="codigo"
                            value={form.data.codigo}
                            onChange={(event) =>
                                form.setData('codigo', event.target.value)
                            }
                            autoCapitalize="characters"
                            aria-invalid={form.errors.codigo ? true : undefined}
                            required
                        />
                    </FormField>

                    <FormField
                        id="gtin"
                        label="GTIN/EAN"
                        error={form.errors.gtin}
                        className="md:col-span-2"
                    >
                        <Input
                            id="gtin"
                            inputMode="numeric"
                            maxLength={14}
                            value={form.data.gtin ?? ''}
                            onChange={(event) =>
                                form.setData(
                                    'gtin',
                                    onlyDigits(event.target.value) || null,
                                )
                            }
                            aria-invalid={form.errors.gtin ? true : undefined}
                        />
                    </FormField>

                    <FormField
                        id="preco_referencia"
                        label="Preço de referência"
                        error={form.errors.preco_referencia}
                        className="md:col-span-2"
                    >
                        <MoneyInput
                            id="preco_referencia"
                            value={form.data.preco_referencia}
                            onValueChange={(cents) =>
                                form.setData('preco_referencia', cents)
                            }
                            aria-invalid={
                                form.errors.preco_referencia ? true : undefined
                            }
                        />
                    </FormField>

                    <FormField
                        id="descricao"
                        label="Descrição"
                        error={form.errors.descricao}
                        className="md:col-span-6"
                    >
                        <Textarea
                            id="descricao"
                            rows={3}
                            value={form.data.descricao ?? ''}
                            onChange={(event) =>
                                form.setData(
                                    'descricao',
                                    event.target.value || null,
                                )
                            }
                            aria-invalid={
                                form.errors.descricao ? true : undefined
                            }
                        />
                    </FormField>

                    <label
                        htmlFor="ativo"
                        className="flex min-h-11 cursor-pointer items-center gap-3 text-sm font-medium md:col-span-6"
                    >
                        <Checkbox
                            id="ativo"
                            checked={form.data.ativo}
                            onCheckedChange={(value) =>
                                form.setData('ativo', value === true)
                            }
                        />
                        Kit ativo
                    </label>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Componentes</CardTitle>
                    <CardDescription>
                        SKUs que formam o kit e quantas unidades de cada um vão
                        em 1 kit.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    <SkuPicker
                        id="componentes"
                        excluir={form.data.componentes.map((c) => c.sku_id)}
                        onSelect={adicionar}
                        aria-invalid={errors.componentes ? true : undefined}
                    />
                    <InputError message={errors.componentes} />

                    {form.data.componentes.length > 0 && (
                        <ul className="divide-y rounded-lg border">
                            {form.data.componentes.map((componente, index) => {
                                const sku = skus[componente.sku_id];
                                const erro =
                                    errors[`componentes.${index}.sku_id`] ??
                                    errors[`componentes.${index}.quantidade`];

                                return (
                                    <li
                                        key={componente.sku_id}
                                        className="flex flex-col gap-3 p-3 sm:flex-row sm:items-center"
                                    >
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">
                                                {sku?.codigo ??
                                                    `SKU #${componente.sku_id}`}
                                            </p>
                                            {sku && (
                                                <p className="truncate text-xs text-muted-foreground">
                                                    {sku.descricao} ·
                                                    Disponível: {sku.disponivel}{' '}
                                                    · Custo:{' '}
                                                    {formatMoney(
                                                        sku.custo_medio,
                                                    )}
                                                </p>
                                            )}
                                            <InputError message={erro} />
                                        </div>
                                        <div className="flex items-center gap-1">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="icon"
                                                onClick={() =>
                                                    setQuantidade(
                                                        index,
                                                        componente.quantidade -
                                                            1,
                                                    )
                                                }
                                                disabled={
                                                    componente.quantidade <= 1
                                                }
                                                aria-label="Diminuir quantidade"
                                            >
                                                <Minus />
                                            </Button>
                                            <Input
                                                inputMode="numeric"
                                                className="w-16 text-center tabular-nums"
                                                value={componente.quantidade}
                                                onChange={(event) =>
                                                    setQuantidade(
                                                        index,
                                                        Number(
                                                            onlyDigits(
                                                                event.target
                                                                    .value,
                                                            ) || 1,
                                                        ),
                                                    )
                                                }
                                                aria-label={`Quantidade de ${sku?.codigo ?? 'componente'} no kit`}
                                            />
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="icon"
                                                onClick={() =>
                                                    setQuantidade(
                                                        index,
                                                        componente.quantidade +
                                                            1,
                                                    )
                                                }
                                                aria-label="Aumentar quantidade"
                                            >
                                                <Plus />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="ml-auto text-destructive hover:text-destructive sm:ml-1"
                                                onClick={() => remover(index)}
                                                aria-label={`Remover ${sku?.codigo ?? 'componente'}`}
                                            >
                                                <Trash2 />
                                            </Button>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}

                    <dl className="grid grid-cols-3 gap-2 rounded-lg bg-muted/50 p-3 text-sm">
                        <div>
                            <dt className="text-muted-foreground">Custo</dt>
                            <dd className="font-medium tabular-nums">
                                {formatMoney(custo)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Margem</dt>
                            <dd
                                className={
                                    margem !== null && margem < 0
                                        ? 'font-medium text-destructive tabular-nums'
                                        : 'font-medium tabular-nums'
                                }
                            >
                                {margem === null ? '—' : formatMoney(margem)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Disponível
                            </dt>
                            <dd className="font-medium tabular-nums">
                                {kitsDisponiveis(componentes)}
                            </dd>
                        </div>
                    </dl>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Envio</CardTitle>
                    <CardDescription>
                        Peso e dimensões do kit embalado, usados no frete dos
                        marketplaces.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <FormField
                        id="peso_gramas"
                        label="Peso (g)"
                        error={form.errors.peso_gramas}
                    >
                        <Input
                            id="peso_gramas"
                            inputMode="numeric"
                            value={form.data.peso_gramas ?? ''}
                            onChange={(event) => {
                                const digits = onlyDigits(event.target.value);
                                form.setData(
                                    'peso_gramas',
                                    digits === '' ? null : Number(digits),
                                );
                            }}
                            aria-invalid={
                                form.errors.peso_gramas ? true : undefined
                            }
                        />
                    </FormField>

                    {DIMENSOES.map(([key, label]) => (
                        <FormField
                            key={key}
                            id={key}
                            label={label}
                            error={form.errors[key]}
                        >
                            <Input
                                id={key}
                                inputMode="decimal"
                                value={form.data[key] ?? ''}
                                onChange={(event) =>
                                    form.setData(
                                        key,
                                        event.target.value.replace(
                                            /[^\d.,]/g,
                                            '',
                                        ) || null,
                                    )
                                }
                                aria-invalid={
                                    form.errors[key] ? true : undefined
                                }
                            />
                        </FormField>
                    ))}
                </CardContent>
            </Card>

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button variant="outline" asChild>
                    <Link href={KitController.index()}>Cancelar</Link>
                </Button>
                <Button
                    type="submit"
                    disabled={form.processing}
                    data-test="salvar-kit"
                >
                    {form.processing && <Spinner />}
                    {kit ? 'Salvar alterações' : 'Cadastrar kit'}
                </Button>
            </div>
        </form>
    );
}
