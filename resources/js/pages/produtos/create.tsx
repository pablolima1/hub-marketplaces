import { Head } from '@inertiajs/react';
import ProdutoController from '@/actions/App/Http/Controllers/ProdutoController';
import { PageHeader } from '@/components/page-header';
import { ProdutoForm } from '@/components/produtos/produto-form';

export default function ProdutosCreate() {
    return (
        <>
            <Head title="Novo produto" />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Novo produto"
                    description="Cadastre o produto e as variações (SKUs) que você vende."
                />
                <ProdutoForm />
            </div>
        </>
    );
}

ProdutosCreate.layout = {
    breadcrumbs: [
        { title: 'Produtos', href: ProdutoController.index() },
        { title: 'Novo', href: ProdutoController.create() },
    ],
};
