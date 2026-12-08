import { Head } from '@inertiajs/react';
import KitController from '@/actions/App/Http/Controllers/KitController';
import { KitForm } from '@/components/kits/kit-form';
import { PageHeader } from '@/components/page-header';

export default function KitsCreate() {
    return (
        <>
            <Head title="Novo kit" />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Novo kit"
                    description="Monte o kit a partir dos SKUs que você já tem no catálogo."
                />
                <KitForm />
            </div>
        </>
    );
}

KitsCreate.layout = {
    breadcrumbs: [
        { title: 'Kits', href: KitController.index() },
        { title: 'Novo', href: KitController.create() },
    ],
};
