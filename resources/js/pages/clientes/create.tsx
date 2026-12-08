import { Head } from '@inertiajs/react';
import ClienteController from '@/actions/App/Http/Controllers/ClienteController';
import { ClienteForm } from '@/components/clientes/cliente-form';
import { PageHeader } from '@/components/page-header';
import type { SelectOption } from '@/types';

type Props = {
    statusOptions: SelectOption<App.Enums.ClienteStatus>[];
};

export default function ClientesCreate({ statusOptions }: Props) {
    return (
        <>
            <Head title="Novo cliente" />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Novo cliente"
                    description="Preencha os dados para cadastrar um cliente."
                />
                <ClienteForm statusOptions={statusOptions} />
            </div>
        </>
    );
}

ClientesCreate.layout = {
    breadcrumbs: [
        { title: 'Clientes', href: ClienteController.index() },
        { title: 'Novo', href: ClienteController.create() },
    ],
};
