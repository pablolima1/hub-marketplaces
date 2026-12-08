import { Head, setLayoutProps } from '@inertiajs/react';
import KitController from '@/actions/App/Http/Controllers/KitController';
import { KitForm } from '@/components/kits/kit-form';
import { PageHeader } from '@/components/page-header';

type Props = {
    kit: App.Data.KitDetalheData;
};

export default function KitsEdit({ kit }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Kits', href: KitController.index() },
            { title: kit.nome, href: KitController.edit(kit.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${kit.nome}`} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Editar kit"
                    description={`${kit.nome} · ${kit.codigo}`}
                />
                <KitForm kit={kit} />
            </div>
        </>
    );
}
