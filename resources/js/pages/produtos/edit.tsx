import { Head, setLayoutProps } from '@inertiajs/react';
import ProdutoController from '@/actions/App/Http/Controllers/ProdutoController';
import { PageHeader } from '@/components/page-header';
import { ProdutoForm } from '@/components/produtos/produto-form';

type Props = {
    produto: App.Data.ProdutoDetalheData;
};

export default function ProdutosEdit({ produto }: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Produtos', href: ProdutoController.index() },
            { title: produto.nome, href: ProdutoController.edit(produto.id) },
        ],
    });

    return (
        <>
            <Head title={`Editar ${produto.nome}`} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
                <PageHeader title="Editar produto" description={produto.nome} />
                <ProdutoForm produto={produto} />
            </div>
        </>
    );
}
