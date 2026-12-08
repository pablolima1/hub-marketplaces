import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { PaginationMeta } from '@/types';

type Props = {
    meta: PaginationMeta;
    /** Rótulo do item no plural, ex.: "clientes". */
    itemLabel?: string;
};

/**
 * Paginação simples (anterior/próxima). As URLs vêm do servidor já com a
 * query string atual (busca, filtros, ordenação) preservada.
 */
export function PaginationNav({ meta, itemLabel = 'registros' }: Props) {
    if (meta.total === 0) {
        return null;
    }

    return (
        <nav
            aria-label="Paginação"
            className="flex flex-col items-center justify-between gap-3 text-sm text-muted-foreground sm:flex-row"
        >
            <p>
                {meta.from}–{meta.to} de {meta.total} {itemLabel}
            </p>

            {meta.last_page > 1 && (
                <div className="flex w-full items-center gap-2 sm:w-auto">
                    <PageButton href={meta.prev_page_url} label="Anterior">
                        <ChevronLeft />
                        <span>Anterior</span>
                    </PageButton>
                    <span className="px-2 whitespace-nowrap">
                        {meta.current_page} / {meta.last_page}
                    </span>
                    <PageButton href={meta.next_page_url} label="Próxima">
                        <span>Próxima</span>
                        <ChevronRight />
                    </PageButton>
                </div>
            )}
        </nav>
    );
}

function PageButton({
    href,
    label,
    children,
}: {
    href: string | null;
    label: string;
    children: React.ReactNode;
}) {
    if (!href) {
        return (
            <Button
                variant="outline"
                className="flex-1 sm:flex-none"
                disabled
                aria-label={label}
            >
                {children}
            </Button>
        );
    }

    return (
        <Button variant="outline" className="flex-1 sm:flex-none" asChild>
            <Link href={href} preserveScroll preserveState aria-label={label}>
                {children}
            </Link>
        </Button>
    );
}
