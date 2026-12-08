import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-react';
import type { Key, ReactNode } from 'react';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';

export type SortDirection = App.Enums.SortDirection;

export type DataTableColumn<T> = {
    key: string;
    header: string;
    cell: (row: T) => ReactNode;
    /** Coluna ordenável pelo servidor (valor enviado em `onSort`). */
    sortKey?: string;
    /** Classes da célula, ex.: 'hidden lg:table-cell' para esconder em telas médias. */
    className?: string;
};

type Props<T> = {
    data: T[];
    columns: DataTableColumn<T>[];
    rowKey: (row: T) => Key;
    /** Como cada item aparece no celular (lista de cards). */
    mobileCard: (row: T) => ReactNode;
    sort?: {
        column: string;
        direction: SortDirection;
        onSort: (column: string) => void;
    };
    /** Exibido quando `data` está vazio (ex.: <EmptyState />). */
    empty?: ReactNode;
};

/**
 * Tabela responsiva: tabela a partir de `md` (768px) e lista de cards abaixo disso.
 * A troca é feita só com CSS, então não há "pulo" de layout no carregamento.
 */
export function DataTable<T>({
    data,
    columns,
    rowKey,
    mobileCard,
    sort,
    empty,
}: Props<T>) {
    if (data.length === 0 && empty) {
        return <>{empty}</>;
    }

    return (
        <>
            <ul className="flex flex-col gap-3 md:hidden">
                {data.map((row) => (
                    <li key={rowKey(row)}>{mobileCard(row)}</li>
                ))}
            </ul>

            <div className="hidden overflow-hidden rounded-xl border md:block">
                <Table>
                    <TableHeader>
                        <TableRow className="bg-muted/50 hover:bg-muted/50">
                            {columns.map((column) => (
                                <TableHead
                                    key={column.key}
                                    className={column.className}
                                    aria-sort={
                                        sort && column.sortKey === sort.column
                                            ? sort.direction === 'asc'
                                                ? 'ascending'
                                                : 'descending'
                                            : undefined
                                    }
                                >
                                    {sort && column.sortKey ? (
                                        <SortButton
                                            label={column.header}
                                            active={
                                                column.sortKey === sort.column
                                            }
                                            direction={sort.direction}
                                            onClick={() =>
                                                sort.onSort(
                                                    column.sortKey as string,
                                                )
                                            }
                                        />
                                    ) : (
                                        column.header
                                    )}
                                </TableHead>
                            ))}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {data.map((row) => (
                            <TableRow key={rowKey(row)}>
                                {columns.map((column) => (
                                    <TableCell
                                        key={column.key}
                                        className={column.className}
                                    >
                                        {column.cell(row)}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </>
    );
}

function SortButton({
    label,
    active,
    direction,
    onClick,
}: {
    label: string;
    active: boolean;
    direction: SortDirection;
    onClick: () => void;
}) {
    const Icon = !active
        ? ArrowUpDown
        : direction === 'asc'
          ? ArrowUp
          : ArrowDown;

    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                '-ml-2 inline-flex h-8 items-center gap-1 rounded-md px-2 hover:bg-accent hover:text-accent-foreground',
                active && 'text-foreground',
            )}
        >
            {label}
            <Icon className="size-3.5" aria-hidden="true" />
        </button>
    );
}
