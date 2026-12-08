import { Head, router, useForm } from '@inertiajs/react';
import { ShieldCheck, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import CertificadoDigitalController from '@/actions/App/Http/Controllers/Settings/CertificadoDigitalController';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormField } from '@/components/form-field';
import Heading from '@/components/heading';
import PasswordInput from '@/components/password-input';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { formatCnpj, formatDate, formatDateTime } from '@/lib/formatters';
import { edit as editCertificado } from '@/routes/certificado';

type Props = {
    certificado: App.Data.CertificadoDigitalData | null;
    ufs: App.Enums.Uf[];
};

/** Formulário de envio do .pfx (arquivo + senha + UF da empresa). */
type CertificadoForm = {
    certificado: File | null;
    senha: string;
    uf: App.Enums.Uf | '';
};

const DIAS_AVISO_VENCIMENTO = 30;

function diasAte(data: string): number {
    return Math.ceil((new Date(data).getTime() - Date.now()) / 86_400_000);
}

export default function Certificado({ certificado, ufs }: Props) {
    const form = useForm<CertificadoForm>({
        certificado: null,
        senha: '',
        uf: certificado?.uf ?? '',
    });
    const [removendo, setRemovendo] = useState(false);
    const [processandoRemocao, setProcessandoRemocao] = useState(false);
    const diasRestantes = certificado ? diasAte(certificado.valido_ate) : null;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.submit(CertificadoDigitalController.update(), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
            onError: () =>
                toast.error('Não foi possível salvar o certificado.'),
        });
    };

    const remover = () =>
        router.visit(CertificadoDigitalController.destroy(), {
            preserveScroll: true,
            onStart: () => setProcessandoRemocao(true),
            onFinish: () => setProcessandoRemocao(false),
            onSuccess: () => setRemovendo(false),
        });

    return (
        <>
            <Head title="Certificado digital" />

            <h1 className="sr-only">Certificado digital</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Certificado digital"
                    description="Certificado A1 da empresa, usado para buscar na SEFAZ as notas de compra emitidas para o seu CNPJ."
                />

                {certificado ? (
                    <Alert
                        variant={
                            diasRestantes !== null &&
                            diasRestantes <= DIAS_AVISO_VENCIMENTO
                                ? 'destructive'
                                : 'default'
                        }
                    >
                        {diasRestantes !== null &&
                        diasRestantes <= DIAS_AVISO_VENCIMENTO ? (
                            <TriangleAlert />
                        ) : (
                            <ShieldCheck />
                        )}
                        <AlertTitle className="line-clamp-none">
                            {certificado.titular}
                        </AlertTitle>
                        <AlertDescription>
                            <p>
                                CNPJ {formatCnpj(certificado.cnpj)} ·{' '}
                                {certificado.uf}
                            </p>
                            <p>
                                {diasRestantes !== null && diasRestantes < 0
                                    ? `Vencido em ${formatDate(certificado.valido_ate)}`
                                    : `Válido até ${formatDate(certificado.valido_ate)}${
                                          diasRestantes !== null &&
                                          diasRestantes <= DIAS_AVISO_VENCIMENTO
                                              ? ` (faltam ${diasRestantes} dias, renove o certificado)`
                                              : ''
                                      }`}
                            </p>
                            {certificado.ultima_consulta_em && (
                                <p>
                                    Última consulta à SEFAZ:{' '}
                                    {formatDateTime(
                                        certificado.ultima_consulta_em,
                                    )}
                                    {certificado.ultima_mensagem &&
                                        ` · ${certificado.ultima_mensagem}`}
                                </p>
                            )}
                        </AlertDescription>
                    </Alert>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Nenhum certificado cadastrado.
                    </p>
                )}

                <form onSubmit={submit} className="space-y-6" noValidate>
                    <FormField
                        id="certificado"
                        label={
                            certificado
                                ? 'Trocar certificado (.pfx)'
                                : 'Arquivo do certificado (.pfx)'
                        }
                        error={form.errors.certificado}
                        required
                    >
                        <Input
                            id="certificado"
                            type="file"
                            accept=".pfx,.p12"
                            onChange={(event) =>
                                form.setData(
                                    'certificado',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            aria-invalid={
                                form.errors.certificado ? true : undefined
                            }
                        />
                    </FormField>

                    <FormField
                        id="senha"
                        label="Senha do certificado"
                        error={form.errors.senha}
                        required
                    >
                        <PasswordInput
                            id="senha"
                            value={form.data.senha}
                            onChange={(event) =>
                                form.setData('senha', event.target.value)
                            }
                            autoComplete="off"
                            aria-invalid={form.errors.senha ? true : undefined}
                        />
                    </FormField>

                    <FormField
                        id="uf"
                        label="UF da empresa"
                        error={form.errors.uf}
                        required
                    >
                        <Select
                            value={form.data.uf}
                            onValueChange={(value) =>
                                form.setData('uf', value as App.Enums.Uf)
                            }
                        >
                            <SelectTrigger id="uf" className="w-full sm:w-32">
                                <SelectValue placeholder="UF" />
                            </SelectTrigger>
                            <SelectContent>
                                {ufs.map((uf) => (
                                    <SelectItem key={uf} value={uf}>
                                        {uf}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    <p className="text-xs text-muted-foreground">
                        O arquivo e a senha ficam guardados criptografados e
                        nunca são exibidos de novo.
                    </p>

                    <div className="flex flex-col-reverse gap-2 sm:flex-row">
                        {certificado && (
                            <Button
                                type="button"
                                variant="outline"
                                className="text-destructive hover:text-destructive"
                                onClick={() => setRemovendo(true)}
                            >
                                Remover certificado
                            </Button>
                        )}
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner />}
                            Salvar certificado
                        </Button>
                    </div>
                </form>
            </div>

            <ConfirmDialog
                open={removendo}
                onOpenChange={setRemovendo}
                title="Remover certificado?"
                description="A busca automática de notas na SEFAZ para de funcionar até você enviar outro certificado."
                confirmLabel="Remover"
                variant="destructive"
                processing={processandoRemocao}
                onConfirm={remover}
            />
        </>
    );
}

Certificado.layout = {
    breadcrumbs: [{ title: 'Certificado digital', href: editCertificado() }],
};
