import { Head, setLayoutProps } from '@inertiajs/react';
import ClienteController from '@/actions/App/Http/Controllers/ClienteController';
import { ClienteForm } from '@/components/clientes/cliente-form';
import { PageHeader } from '@/components/page-header';
import { formatCpfCnpj } from '@/lib/formatters';
import type { SelectOption } from '@/types';

type Props = {
    cliente: App.Data.ClienteData;
    statusOptions: SelectOption<App.Enums.ClienteStatus>[];
};

export default function ClientesEdit({ cliente, statusOptions }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Clientes', href: ClienteController.index() },
            { title: cliente.nome, href: ClienteController.edit(cliente.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${cliente.nome}`} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Editar cliente"
                    description={`${cliente.nome} · ${formatCpfCnpj(cliente.cpf_cnpj)}`}
                />
                <ClienteForm cliente={cliente} statusOptions={statusOptions} />
            </div>
        </>
    );
}
