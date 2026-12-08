import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type Props = {
    /** Deve ser igual ao `id` do input filho (liga o label ao campo). */
    id: string;
    label: string;
    error?: string;
    description?: string;
    required?: boolean;
    className?: string;
    children: ReactNode;
};

/** Label + campo + mensagem de erro/ajuda, no padrão do projeto. */
export function FormField({
    id,
    label,
    error,
    description,
    required,
    className,
    children,
}: Props) {
    return (
        <div className={cn('grid gap-2', className)}>
            <Label htmlFor={id}>
                {label}
                {required && (
                    <span className="text-destructive" aria-hidden="true">
                        *
                    </span>
                )}
            </Label>
            {children}
            {description && !error && (
                <p className="text-xs text-muted-foreground">{description}</p>
            )}
            <InputError message={error} />
        </div>
    );
}
