import { Link, useForm } from '@inertiajs/react';
import { useRef } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import ClienteController from '@/actions/App/Http/Controllers/ClienteController';
import { FormField } from '@/components/form-field';
import {
    CepInput,
    CpfCnpjInput,
    TelefoneInput,
} from '@/components/masked-input';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { useViaCep } from '@/hooks/use-via-cep';
import { UFS } from '@/lib/constants';
import type { SelectOption } from '@/types';

type ClienteFormData = App.Data.ClienteFormData;

type Props = {
    /** Cliente em edição; ausente no cadastro. */
    cliente?: App.Data.ClienteData;
    statusOptions: SelectOption<App.Enums.ClienteStatus>[];
};

function initialData(cliente?: App.Data.ClienteData): ClienteFormData {
    return {
        nome: cliente?.nome ?? '',
        cpf_cnpj: cliente?.cpf_cnpj ?? '',
        telefone: cliente?.telefone ?? null,
        email: cliente?.email ?? null,
        cep: cliente?.cep ?? null,
        logradouro: cliente?.logradouro ?? null,
        numero: cliente?.numero ?? null,
        complemento: cliente?.complemento ?? null,
        bairro: cliente?.bairro ?? null,
        cidade: cliente?.cidade ?? null,
        uf: cliente?.uf ?? null,
        status: cliente?.status ?? 'ativo',
    };
}

/**
 * Formulário de cadastro/edição de cliente (usado por pages/clientes/create e edit).
 */
export function ClienteForm({ cliente, statusOptions }: Props) {
    const form = useForm<ClienteFormData>(initialData(cliente));
    const viaCep = useViaCep();
    const numeroRef = useRef<HTMLInputElement>(null);
    const lastCepRef = useRef(cliente?.cep ?? '');

    const handleCepChange = async (cep: string) => {
        form.setData('cep', cep || null);

        if (cep.length !== 8 || cep === lastCepRef.current) {
            return;
        }

        lastCepRef.current = cep;
        const endereco = await viaCep.buscar(cep);

        if (!endereco) {
            return;
        }

        form.setData((data) => ({
            ...data,
            logradouro: endereco.logradouro || data.logradouro,
            bairro: endereco.bairro || data.bairro,
            cidade: endereco.cidade || data.cidade,
            uf: endereco.uf || data.uf,
            complemento: data.complemento || endereco.complemento || null,
        }));
        numeroRef.current?.focus();
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.submit(
            cliente
                ? ClienteController.update(cliente.id)
                : ClienteController.store(),
            {
                preserveScroll: true,
                onError: () => toast.error('Verifique os campos destacados.'),
            },
        );
    };

    const text = (key: keyof ClienteFormData) => ({
        id: key,
        name: key,
        value: (form.data[key] as string | null) ?? '',
        onChange: (event: React.ChangeEvent<HTMLInputElement>) =>
            form.setData(key, event.target.value || null),
        'aria-invalid': form.errors[key] ? true : undefined,
    });

    return (
        <form onSubmit={submit} className="space-y-6" noValidate>
            <Card>
                <CardHeader>
                    <CardTitle>Dados do cliente</CardTitle>
                    <CardDescription>
                        Pessoa física (CPF) ou jurídica (CNPJ).
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-6">
                    <FormField
                        id="nome"
                        label="Nome / Razão social"
                        error={form.errors.nome}
                        required
                        className="md:col-span-4"
                    >
                        <Input
                            {...text('nome')}
                            value={form.data.nome}
                            onChange={(event) =>
                                form.setData('nome', event.target.value)
                            }
                            autoComplete="name"
                            autoFocus={!cliente}
                            required
                        />
                    </FormField>

                    <FormField
                        id="status"
                        label="Status"
                        error={form.errors.status}
                        required
                        className="md:col-span-2"
                    >
                        <Select
                            value={form.data.status}
                            onValueChange={(value) =>
                                form.setData(
                                    'status',
                                    value as App.Enums.ClienteStatus,
                                )
                            }
                        >
                            <SelectTrigger id="status" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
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
                    </FormField>

                    <FormField
                        id="cpf_cnpj"
                        label="CPF ou CNPJ"
                        error={form.errors.cpf_cnpj}
                        required
                        className="md:col-span-3"
                    >
                        <CpfCnpjInput
                            id="cpf_cnpj"
                            name="cpf_cnpj"
                            value={form.data.cpf_cnpj}
                            onValueChange={(value) =>
                                form.setData('cpf_cnpj', value)
                            }
                            aria-invalid={
                                form.errors.cpf_cnpj ? true : undefined
                            }
                            required
                        />
                    </FormField>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Contato</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-2">
                    <FormField
                        id="telefone"
                        label="Telefone"
                        error={form.errors.telefone}
                    >
                        <TelefoneInput
                            id="telefone"
                            name="telefone"
                            value={form.data.telefone}
                            onValueChange={(value) =>
                                form.setData('telefone', value || null)
                            }
                            aria-invalid={
                                form.errors.telefone ? true : undefined
                            }
                        />
                    </FormField>

                    <FormField
                        id="email"
                        label="E-mail"
                        error={form.errors.email}
                    >
                        <Input
                            {...text('email')}
                            type="email"
                            inputMode="email"
                            autoComplete="email"
                            autoCapitalize="none"
                            placeholder="email@exemplo.com.br"
                        />
                    </FormField>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Endereço</CardTitle>
                    <CardDescription>
                        Informe o CEP para preencher o endereço automaticamente.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-6">
                    <FormField
                        id="cep"
                        label="CEP"
                        error={form.errors.cep ?? viaCep.error ?? undefined}
                        className="md:col-span-2"
                    >
                        <div className="relative">
                            <CepInput
                                id="cep"
                                name="cep"
                                value={form.data.cep}
                                onValueChange={(value) =>
                                    void handleCepChange(value)
                                }
                                aria-invalid={
                                    form.errors.cep ? true : undefined
                                }
                            />
                            {viaCep.loading && (
                                <Spinner className="absolute top-1/2 right-3 -translate-y-1/2" />
                            )}
                        </div>
                    </FormField>

                    <FormField
                        id="logradouro"
                        label="Logradouro"
                        error={form.errors.logradouro}
                        className="md:col-span-4"
                    >
                        <Input
                            {...text('logradouro')}
                            autoComplete="address-line1"
                        />
                    </FormField>

                    <FormField
                        id="numero"
                        label="Número"
                        error={form.errors.numero}
                        className="md:col-span-2"
                    >
                        <Input {...text('numero')} ref={numeroRef} />
                    </FormField>

                    <FormField
                        id="complemento"
                        label="Complemento"
                        error={form.errors.complemento}
                        className="md:col-span-4"
                    >
                        <Input
                            {...text('complemento')}
                            autoComplete="address-line2"
                        />
                    </FormField>

                    <FormField
                        id="bairro"
                        label="Bairro"
                        error={form.errors.bairro}
                        className="md:col-span-2"
                    >
                        <Input {...text('bairro')} />
                    </FormField>

                    <FormField
                        id="cidade"
                        label="Cidade"
                        error={form.errors.cidade}
                        className="md:col-span-3"
                    >
                        <Input
                            {...text('cidade')}
                            autoComplete="address-level2"
                        />
                    </FormField>

                    <FormField
                        id="uf"
                        label="UF"
                        error={form.errors.uf}
                        className="md:col-span-1"
                    >
                        <Select
                            value={form.data.uf ?? ''}
                            onValueChange={(value) =>
                                form.setData('uf', value as App.Enums.Uf)
                            }
                        >
                            <SelectTrigger id="uf" className="w-full">
                                <SelectValue placeholder="UF" />
                            </SelectTrigger>
                            <SelectContent>
                                {UFS.map((uf) => (
                                    <SelectItem key={uf} value={uf}>
                                        {uf}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>
                </CardContent>
            </Card>

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button variant="outline" asChild>
                    <Link href={ClienteController.index()}>Cancelar</Link>
                </Button>
                <Button
                    type="submit"
                    disabled={form.processing}
                    data-test="salvar-cliente"
                >
                    {form.processing && <Spinner />}
                    {cliente ? 'Salvar alterações' : 'Cadastrar cliente'}
                </Button>
            </div>
        </form>
    );
}
