import { Link, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { toast } from 'sonner';
import ProdutoController from '@/actions/App/Http/Controllers/ProdutoController';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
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

type ProdutoFormData = App.Data.ProdutoFormData;
type SkuFormData = App.Data.SkuFormData;

type Props = {
    /** Produto em edição; ausente no cadastro. */
    produto?: App.Data.ProdutoDetalheData;
};

function novoSku(): SkuFormData {
    return {
        id: null,
        codigo: '',
        nome_variacao: null,
        gtin: null,
        preco_referencia: null,
        estoque_minimo: 0,
        peso_gramas: null,
        altura_cm: null,
        largura_cm: null,
        comprimento_cm: null,
        ativo: true,
    };
}

function initialData(produto?: App.Data.ProdutoDetalheData): ProdutoFormData {
    return {
        nome: produto?.nome ?? '',
        marca: produto?.marca ?? null,
        descricao: produto?.descricao ?? null,
        ativo: produto?.ativo ?? true,
        skus: produto?.skus.length
            ? produto.skus.map((sku) => ({
                  id: sku.id,
                  codigo: sku.codigo,
                  nome_variacao: sku.nome_variacao,
                  gtin: sku.gtin,
                  preco_referencia: sku.preco_referencia,
                  estoque_minimo: sku.estoque_minimo,
                  peso_gramas: sku.peso_gramas,
                  altura_cm: sku.altura_cm,
                  largura_cm: sku.largura_cm,
                  comprimento_cm: sku.comprimento_cm,
                  ativo: sku.ativo,
              }))
            : [novoSku()],
    };
}

/** Converte o texto de um campo inteiro (só dígitos) em número; vazio vira `null`. */
function toInt(value: string): number | null {
    const digits = onlyDigits(value);

    return digits === '' ? null : Number(digits);
}

/** Checkbox com rótulo e área de toque de 44px. */
function CheckboxField({
    id,
    checked,
    onChange,
    children,
}: {
    id: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
    children: ReactNode;
}) {
    return (
        <label
            htmlFor={id}
            className="flex min-h-11 cursor-pointer items-center gap-3 text-sm font-medium"
        >
            <Checkbox
                id={id}
                checked={checked}
                onCheckedChange={(value) => onChange(value === true)}
            />
            {children}
        </label>
    );
}

/**
 * Formulário de cadastro/edição de produto com as variações (SKUs).
 * Usado por pages/produtos/create e edit.
 */
export function ProdutoForm({ produto }: Props) {
    const form = useForm<ProdutoFormData>(initialData(produto));
    const errors: Partial<Record<string, string>> = form.errors;
    const skusSalvos = new Map(produto?.skus.map((sku) => [sku.id, sku]));

    // Chaves estáveis para a lista de variações (SKUs novos ainda não têm id).
    const proximaChave = useRef(form.data.skus.length);
    const [chaves, setChaves] = useState(() =>
        form.data.skus.map((_, index) => index),
    );

    const setSku = <K extends keyof SkuFormData>(
        index: number,
        key: K,
        value: SkuFormData[K],
    ) =>
        form.setData(
            'skus',
            form.data.skus.map((sku, i) =>
                i === index ? { ...sku, [key]: value } : sku,
            ),
        );

    const adicionarSku = () => {
        form.setData('skus', [...form.data.skus, novoSku()]);
        setChaves([...chaves, proximaChave.current++]);
    };

    const removerSku = (index: number) => {
        form.setData(
            'skus',
            form.data.skus.filter((_, i) => i !== index),
        );
        setChaves(chaves.filter((_, i) => i !== index));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.submit(
            produto
                ? ProdutoController.update(produto.id)
                : ProdutoController.store(),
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
                    <CardTitle>Dados do produto</CardTitle>
                    <CardDescription>
                        Informações gerais, iguais para todas as variações.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-6">
                    <FormField
                        id="nome"
                        label="Nome"
                        error={form.errors.nome}
                        required
                        className="md:col-span-4"
                    >
                        <Input
                            id="nome"
                            name="nome"
                            value={form.data.nome}
                            onChange={(event) =>
                                form.setData('nome', event.target.value)
                            }
                            aria-invalid={form.errors.nome ? true : undefined}
                            autoFocus={!produto}
                            required
                        />
                    </FormField>

                    <FormField
                        id="marca"
                        label="Marca"
                        error={form.errors.marca}
                        className="md:col-span-2"
                    >
                        <Input
                            id="marca"
                            name="marca"
                            value={form.data.marca ?? ''}
                            onChange={(event) =>
                                form.setData(
                                    'marca',
                                    event.target.value || null,
                                )
                            }
                            aria-invalid={form.errors.marca ? true : undefined}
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
                            name="descricao"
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

                    <div className="md:col-span-6">
                        <CheckboxField
                            id="ativo"
                            checked={form.data.ativo}
                            onChange={(checked) =>
                                form.setData('ativo', checked)
                            }
                        >
                            Produto ativo
                        </CheckboxField>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Variações (SKUs)</CardTitle>
                    <CardDescription>
                        Cada variação tem código, estoque e preço próprios. O
                        código é o mesmo usado nos marketplaces.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    <InputError message={errors.skus} />

                    {form.data.skus.map((sku, index) => {
                        const salvo =
                            sku.id !== null
                                ? skusSalvos.get(sku.id)
                                : undefined;
                        const campo = (key: keyof SkuFormData) =>
                            `skus.${index}.${key}`;
                        const erro = (key: keyof SkuFormData) =>
                            errors[campo(key)];

                        return (
                            <fieldset
                                key={chaves[index]}
                                className="space-y-4 rounded-lg border p-4"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <legend className="text-sm font-semibold">
                                        {sku.codigo || `Variação ${index + 1}`}
                                    </legend>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="text-destructive hover:text-destructive"
                                        onClick={() => removerSku(index)}
                                        disabled={
                                            form.data.skus.length === 1 ||
                                            salvo?.tem_movimentacoes
                                        }
                                        aria-label={`Remover variação ${sku.codigo || index + 1}`}
                                        title={
                                            salvo?.tem_movimentacoes
                                                ? 'Tem movimentação de estoque: inative em vez de remover.'
                                                : undefined
                                        }
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>

                                {salvo && (
                                    <p className="text-sm text-muted-foreground">
                                        Estoque: {salvo.estoque_total} · Custo
                                        médio: {formatMoney(salvo.custo_medio)}
                                    </p>
                                )}

                                <div className="grid grid-cols-2 gap-4 md:grid-cols-6">
                                    <FormField
                                        id={campo('codigo')}
                                        label="Código (SKU)"
                                        error={erro('codigo')}
                                        required
                                        className="col-span-2 md:col-span-2"
                                    >
                                        <Input
                                            id={campo('codigo')}
                                            value={sku.codigo}
                                            onChange={(event) =>
                                                setSku(
                                                    index,
                                                    'codigo',
                                                    event.target.value,
                                                )
                                            }
                                            autoCapitalize="characters"
                                            aria-invalid={
                                                erro('codigo')
                                                    ? true
                                                    : undefined
                                            }
                                            required
                                        />
                                    </FormField>

                                    <FormField
                                        id={campo('nome_variacao')}
                                        label="Variação"
                                        description="Ex.: Azul / M"
                                        error={erro('nome_variacao')}
                                        className="col-span-2 md:col-span-2"
                                    >
                                        <Input
                                            id={campo('nome_variacao')}
                                            value={sku.nome_variacao ?? ''}
                                            onChange={(event) =>
                                                setSku(
                                                    index,
                                                    'nome_variacao',
                                                    event.target.value || null,
                                                )
                                            }
                                            aria-invalid={
                                                erro('nome_variacao')
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                    </FormField>

                                    <FormField
                                        id={campo('gtin')}
                                        label="GTIN/EAN"
                                        error={erro('gtin')}
                                        className="col-span-2 md:col-span-2"
                                    >
                                        <Input
                                            id={campo('gtin')}
                                            inputMode="numeric"
                                            maxLength={14}
                                            value={sku.gtin ?? ''}
                                            onChange={(event) =>
                                                setSku(
                                                    index,
                                                    'gtin',
                                                    onlyDigits(
                                                        event.target.value,
                                                    ) || null,
                                                )
                                            }
                                            aria-invalid={
                                                erro('gtin') ? true : undefined
                                            }
                                        />
                                    </FormField>

                                    <FormField
                                        id={campo('preco_referencia')}
                                        label="Preço de referência"
                                        error={erro('preco_referencia')}
                                        className="md:col-span-2"
                                    >
                                        <MoneyInput
                                            id={campo('preco_referencia')}
                                            value={sku.preco_referencia}
                                            onValueChange={(cents) =>
                                                setSku(
                                                    index,
                                                    'preco_referencia',
                                                    cents,
                                                )
                                            }
                                            aria-invalid={
                                                erro('preco_referencia')
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                    </FormField>

                                    <FormField
                                        id={campo('estoque_minimo')}
                                        label="Estoque mínimo"
                                        error={erro('estoque_minimo')}
                                        required
                                        className="md:col-span-2"
                                    >
                                        <Input
                                            id={campo('estoque_minimo')}
                                            inputMode="numeric"
                                            value={String(sku.estoque_minimo)}
                                            onChange={(event) =>
                                                setSku(
                                                    index,
                                                    'estoque_minimo',
                                                    toInt(event.target.value) ??
                                                        0,
                                                )
                                            }
                                            aria-invalid={
                                                erro('estoque_minimo')
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                    </FormField>

                                    <FormField
                                        id={campo('peso_gramas')}
                                        label="Peso (g)"
                                        error={erro('peso_gramas')}
                                        className="col-span-2 md:col-span-2"
                                    >
                                        <Input
                                            id={campo('peso_gramas')}
                                            inputMode="numeric"
                                            value={sku.peso_gramas ?? ''}
                                            onChange={(event) =>
                                                setSku(
                                                    index,
                                                    'peso_gramas',
                                                    toInt(event.target.value),
                                                )
                                            }
                                            aria-invalid={
                                                erro('peso_gramas')
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                    </FormField>

                                    {(
                                        [
                                            ['altura_cm', 'Altura (cm)'],
                                            ['largura_cm', 'Largura (cm)'],
                                            [
                                                'comprimento_cm',
                                                'Comprimento (cm)',
                                            ],
                                        ] as const
                                    ).map(([key, label]) => (
                                        <FormField
                                            key={key}
                                            id={campo(key)}
                                            label={label}
                                            error={erro(key)}
                                            className={
                                                key === 'comprimento_cm'
                                                    ? 'col-span-2 md:col-span-2'
                                                    : 'md:col-span-2'
                                            }
                                        >
                                            <Input
                                                id={campo(key)}
                                                inputMode="decimal"
                                                value={sku[key] ?? ''}
                                                onChange={(event) =>
                                                    setSku(
                                                        index,
                                                        key,
                                                        event.target.value.replace(
                                                            /[^\d.,]/g,
                                                            '',
                                                        ) || null,
                                                    )
                                                }
                                                aria-invalid={
                                                    erro(key) ? true : undefined
                                                }
                                            />
                                        </FormField>
                                    ))}
                                </div>

                                <CheckboxField
                                    id={campo('ativo')}
                                    checked={sku.ativo}
                                    onChange={(checked) =>
                                        setSku(index, 'ativo', checked)
                                    }
                                >
                                    Variação ativa
                                </CheckboxField>
                            </fieldset>
                        );
                    })}

                    <Button
                        type="button"
                        variant="outline"
                        className="w-full sm:w-auto"
                        onClick={adicionarSku}
                    >
                        <Plus />
                        Adicionar variação
                    </Button>
                </CardContent>
            </Card>

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button variant="outline" asChild>
                    <Link href={ProdutoController.index()}>Cancelar</Link>
                </Button>
                <Button
                    type="submit"
                    disabled={form.processing}
                    data-test="salvar-produto"
                >
                    {form.processing && <Spinner />}
                    {produto ? 'Salvar alterações' : 'Cadastrar produto'}
                </Button>
            </div>
        </form>
    );
}
