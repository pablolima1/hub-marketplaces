/**
 * Formatação e validação de dados brasileiros (espelho de app/Support/*.php).
 *
 * Convenções:
 * - Dinheiro trafega como inteiro em centavos (123456 = R$ 1.234,56).
 * - CPF, CNPJ, telefone e CEP trafegam sem máscara; a máscara é só visual.
 * - CNPJ aceita o formato alfanumérico (IN RFB nº 2.229/2024).
 */

/** Remove tudo que não for dígito. */
export function onlyDigits(value: string | null | undefined): string {
    return (value ?? '').replace(/\D/g, '');
}

/** Remove máscara de CPF/CNPJ mantendo [0-9A-Z] em maiúsculas. */
export function cleanDocumento(value: string | null | undefined): string {
    return (value ?? '').toUpperCase().replace(/[^0-9A-Z]/g, '');
}

/**
 * Aplica um padrão de máscara de forma progressiva (funciona com valores parciais).
 * `#` = dígito, `A` = letra ou dígito. Qualquer outro caractere é literal.
 */
export function applyPattern(value: string, pattern: string): string {
    let result = '';
    let index = 0;

    for (const token of pattern) {
        if (index >= value.length) {
            break;
        }

        if (token === '#' || token === 'A') {
            const char = value[index];
            const accepted =
                token === '#' ? /\d/.test(char) : /[0-9A-Z]/.test(char);

            if (!accepted) {
                break;
            }

            result += char;
            index++;
        } else {
            result += token;
        }
    }

    return result;
}

export const CPF_PATTERN = '###.###.###-##';
export const CNPJ_PATTERN = 'AA.AAA.AAA/AAAA-##';
export const CEP_PATTERN = '#####-###';

export function formatCpf(value: string | null | undefined): string {
    return applyPattern(onlyDigits(value).slice(0, 11), CPF_PATTERN);
}

export function formatCnpj(value: string | null | undefined): string {
    return applyPattern(cleanDocumento(value).slice(0, 14), CNPJ_PATTERN);
}

/** Até 11 caracteres numéricos formata como CPF; acima disso (ou com letras), como CNPJ. */
export function formatCpfCnpj(value: string | null | undefined): string {
    const clean = cleanDocumento(value).slice(0, 14);

    return clean.length <= 11 && /^\d*$/.test(clean)
        ? applyPattern(clean, CPF_PATTERN)
        : applyPattern(clean, CNPJ_PATTERN);
}

/** (11) 91234-5678 para celular, (11) 3234-5678 para fixo. */
export function formatTelefone(value: string | null | undefined): string {
    const digits = onlyDigits(value).slice(0, 11);

    return applyPattern(
        digits,
        digits.length > 10 ? '(##) #####-####' : '(##) ####-####',
    );
}

export function formatCep(value: string | null | undefined): string {
    return applyPattern(onlyDigits(value).slice(0, 8), CEP_PATTERN);
}

const moneyFormatter = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
});

const decimalFormatter = new Intl.NumberFormat('pt-BR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

/** 123456 => "R$ 1.234,56" (espaço normal, igual ao PHP). */
export function formatMoney(
    cents: number | null | undefined,
    { withSymbol = true }: { withSymbol?: boolean } = {},
): string {
    const value = (cents ?? 0) / 100;

    return withSymbol
        ? moneyFormatter.format(value).replace(/\s/g, ' ')
        : decimalFormatter.format(value);
}

/** "R$ 1.234,56" => 123456. Retorna null para entrada vazia ou inválida. */
export function parseMoney(value: string | null | undefined): number | null {
    if (!value) {
        return null;
    }

    let normalized = value.replace(/[^\d,.-]/g, '');

    if (normalized.includes(',')) {
        normalized = normalized.replace(/\./g, '').replace(',', '.');
    } else if (!/^-?\d+\.\d{1,2}$/.test(normalized)) {
        normalized = normalized.replace(/\./g, '');
    }

    const number = Number(normalized);

    return normalized === '' || Number.isNaN(number)
        ? null
        : Math.round(number * 100);
}

export function isCpf(value: string | null | undefined): boolean {
    const cpf = onlyDigits(value);

    if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) {
        return false;
    }

    for (let position = 9; position < 11; position++) {
        let sum = 0;

        for (let i = 0; i < position; i++) {
            sum += Number(cpf[i]) * (position + 1 - i);
        }

        if (((sum * 10) % 11) % 10 !== Number(cpf[position])) {
            return false;
        }
    }

    return true;
}

export function isCnpj(value: string | null | undefined): boolean {
    const cnpj = cleanDocumento(value);

    if (!/^[0-9A-Z]{12}\d{2}$/.test(cnpj) || /^(\d)\1{13}$/.test(cnpj)) {
        return false;
    }

    const weights = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    for (const position of [12, 13]) {
        const offset = 13 - position;
        let sum = 0;

        for (let i = 0; i < position; i++) {
            sum += (cnpj.charCodeAt(i) - 48) * weights[i + offset];
        }

        const remainder = sum % 11;
        const digit = remainder < 2 ? 0 : 11 - remainder;

        if (digit !== Number(cnpj[position])) {
            return false;
        }
    }

    return true;
}

export function isCpfOrCnpj(value: string | null | undefined): boolean {
    return isCpf(value) || isCnpj(value);
}

const dateFormatter = new Intl.DateTimeFormat('pt-BR', {
    timeZone: 'America/Sao_Paulo',
});

const dateTimeFormatter = new Intl.DateTimeFormat('pt-BR', {
    timeZone: 'America/Sao_Paulo',
    dateStyle: 'short',
    timeStyle: 'short',
});

/** "2026-12-06T14:30:00-03:00" => "06/12/2026" */
export function formatDate(value: string | Date | null | undefined): string {
    return value ? dateFormatter.format(new Date(value)) : '';
}

/** "2026-12-06T14:30:00-03:00" => "06/12/2026, 14:30" */
export function formatDateTime(
    value: string | Date | null | undefined,
): string {
    return value ? dateTimeFormatter.format(new Date(value)) : '';
}
