import { useState } from 'react';
import type { ChangeEvent, ComponentProps } from 'react';
import { Input } from '@/components/ui/input';
import { formatMoney, onlyDigits } from '@/lib/formatters';
import { cn } from '@/lib/utils';

const MAX_CENTS = 99_999_999_999; // R$ 999.999.999,99

export type MoneyInputProps = Omit<
    ComponentProps<'input'>,
    'value' | 'defaultValue' | 'onChange' | 'type'
> & {
    /** Valor em centavos (123456 = R$ 1.234,56). `null` = vazio. */
    value?: number | null;
    defaultValue?: number | null;
    onValueChange?: (cents: number | null) => void;
};

/**
 * Campo de moeda em BRL no estilo "caixa eletrônico": os dígitos entram pela
 * direita (digitar 1, 2, 3 resulta em R$ 1,23). Abre o teclado numérico no
 * celular e trabalha sempre com centavos (inteiro).
 */
export function MoneyInput({
    value,
    defaultValue,
    onValueChange,
    ...props
}: MoneyInputProps) {
    const isControlled = value !== undefined;
    const [internal, setInternal] = useState<number | null>(
        defaultValue ?? null,
    );
    const cents = isControlled ? value : internal;

    const handleChange = (event: ChangeEvent<HTMLInputElement>) => {
        const digits = onlyDigits(event.target.value);
        const next = digits === '' ? null : Math.min(Number(digits), MAX_CENTS);

        if (!isControlled) {
            setInternal(next);
        }

        onValueChange?.(next);
    };

    return (
        <Input
            type="text"
            inputMode="numeric"
            autoComplete="off"
            placeholder="R$ 0,00"
            {...props}
            className={cn('text-right tabular-nums', props.className)}
            value={cents === null ? '' : formatMoney(cents)}
            onChange={handleChange}
        />
    );
}
