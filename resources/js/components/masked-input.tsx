import { useLayoutEffect, useRef, useState } from 'react';
import type { ChangeEvent, ComponentProps } from 'react';
import { Input } from '@/components/ui/input';
import {
    cleanDocumento,
    formatCep,
    formatCnpj,
    formatCpf,
    formatCpfCnpj,
    formatTelefone,
    onlyDigits,
} from '@/lib/formatters';

type NativeInputProps = Omit<
    ComponentProps<'input'>,
    'value' | 'defaultValue' | 'onChange' | 'type'
>;

export type MaskedInputProps = NativeInputProps & {
    /** Valor sem máscara (ex.: "52998224725"). */
    value?: string | null;
    defaultValue?: string | null;
    /** Recebe o valor sem máscara a cada alteração. */
    onValueChange?: (value: string) => void;
};

type MaskConfig = {
    format: (value: string) => string;
    clean: (value: string) => string;
    inputMode: ComponentProps<'input'>['inputMode'];
    autoComplete?: string;
    placeholder?: string;
    autoCapitalize?: string;
};

/** Caracteres que contam como "conteúdo" (não fazem parte da máscara). */
const SIGNIFICANT = /[0-9A-Za-z]/;

function countSignificant(value: string, end: number): number {
    let count = 0;

    for (let i = 0; i < end && i < value.length; i++) {
        if (SIGNIFICANT.test(value[i])) {
            count++;
        }
    }

    return count;
}

function caretForSignificant(formatted: string, significant: number): number {
    if (significant === 0) {
        return 0;
    }

    let count = 0;

    for (let i = 0; i < formatted.length; i++) {
        if (SIGNIFICANT.test(formatted[i])) {
            count++;
        }

        if (count === significant) {
            return i + 1;
        }
    }

    return formatted.length;
}

/**
 * Input com máscara. Exibe o valor formatado, mas entrega o valor limpo em
 * `onValueChange`. Com `name`, o valor formatado é enviado no submit nativo;
 * o backend remove a máscara (Form Request / casts).
 */
function MaskedInput({
    mask,
    value,
    defaultValue,
    onValueChange,
    ...props
}: MaskedInputProps & { mask: MaskConfig }) {
    const inputRef = useRef<HTMLInputElement>(null);
    const pendingCaret = useRef<number | null>(null);
    const isControlled = value !== undefined;
    const [internal, setInternal] = useState(() =>
        mask.format(defaultValue ?? ''),
    );
    const displayed = isControlled ? mask.format(value ?? '') : internal;

    useLayoutEffect(() => {
        if (pendingCaret.current !== null && inputRef.current) {
            inputRef.current.setSelectionRange(
                pendingCaret.current,
                pendingCaret.current,
            );
            pendingCaret.current = null;
        }
    });

    const handleChange = (event: ChangeEvent<HTMLInputElement>) => {
        const input = event.target;
        const caret = input.selectionStart ?? input.value.length;
        const significantBeforeCaret = countSignificant(input.value, caret);
        const formatted = mask.format(input.value);

        if (document.activeElement === input) {
            pendingCaret.current = caretForSignificant(
                formatted,
                significantBeforeCaret,
            );
        }

        if (!isControlled) {
            setInternal(formatted);
        }

        onValueChange?.(mask.clean(formatted));
    };

    return (
        <Input
            ref={inputRef}
            type="text"
            inputMode={mask.inputMode}
            autoComplete={mask.autoComplete ?? 'off'}
            autoCapitalize={mask.autoCapitalize}
            placeholder={mask.placeholder}
            {...props}
            value={displayed}
            onChange={handleChange}
        />
    );
}

const masks = {
    cpf: {
        format: formatCpf,
        clean: onlyDigits,
        inputMode: 'numeric',
        placeholder: '000.000.000-00',
    },
    cnpj: {
        // CNPJ alfanumérico: teclado de texto com letras maiúsculas.
        format: formatCnpj,
        clean: cleanDocumento,
        inputMode: 'text',
        autoCapitalize: 'characters',
        placeholder: '00.000.000/0000-00',
    },
    cpfCnpj: {
        // Teclado numérico (a maioria dos documentos é numérica). Para CNPJ
        // alfanumérico no celular, use <CnpjInput> ou cole o valor.
        format: formatCpfCnpj,
        clean: cleanDocumento,
        inputMode: 'numeric',
        placeholder: 'CPF ou CNPJ',
    },
    telefone: {
        format: formatTelefone,
        clean: onlyDigits,
        inputMode: 'tel',
        autoComplete: 'tel-national',
        placeholder: '(00) 00000-0000',
    },
    cep: {
        format: formatCep,
        clean: onlyDigits,
        inputMode: 'numeric',
        autoComplete: 'postal-code',
        placeholder: '00000-000',
    },
} satisfies Record<string, MaskConfig>;

export function CpfInput(props: MaskedInputProps) {
    return <MaskedInput mask={masks.cpf} {...props} />;
}

export function CnpjInput(props: MaskedInputProps) {
    return <MaskedInput mask={masks.cnpj} {...props} />;
}

export function CpfCnpjInput(props: MaskedInputProps) {
    return <MaskedInput mask={masks.cpfCnpj} {...props} />;
}

export function TelefoneInput(props: MaskedInputProps) {
    return <MaskedInput mask={masks.telefone} {...props} />;
}

export function CepInput(props: MaskedInputProps) {
    return <MaskedInput mask={masks.cep} {...props} />;
}
