import type { ReactNode } from 'react';

type Props = {
    title: string;
    description?: string;
    /** Botões/ações à direita no desktop; abaixo do título no mobile. */
    actions?: ReactNode;
};

/** Cabeçalho padrão de página (título, descrição e ações). */
export function PageHeader({ title, description, actions }: Props) {
    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div className="min-w-0 space-y-1">
                <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                    {title}
                </h1>
                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {actions && (
                <div className="flex shrink-0 flex-wrap gap-2 [&>*]:flex-1 sm:[&>*]:flex-none">
                    {actions}
                </div>
            )}
        </div>
    );
}
