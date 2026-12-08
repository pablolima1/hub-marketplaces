/**
 * Quantas unidades do SKU entram no estoque: quantidade da nota × fator (ex.: 2 CX × 12 = 24).
 * Retorna `null` quando o resultado não é inteiro (ex.: 2,5 KG × 1), porque o estoque conta unidades.
 */
export function unidadesDoItem(
    quantidade: string,
    fator: number,
): number | null {
    const unidades = Number(quantidade) * fator;

    if (!Number.isFinite(unidades) || unidades <= 0) {
        return null;
    }

    const inteiro = Math.round(unidades);

    return Math.abs(unidades - inteiro) > 0.0001 ? null : inteiro;
}

/** Custo de cada unidade em centavos (arredondado), a partir do custo total do item na nota. */
export function custoPorUnidade(custoTotal: number, unidades: number): number {
    return unidades > 0 ? Math.round(custoTotal / unidades) : 0;
}

/** "2.0000" => "2" | "2.5000" => "2,5" (quantidade da nota no formato brasileiro). */
export function formatQuantidade(quantidade: string): string {
    return Number(quantidade).toLocaleString('pt-BR', {
        maximumFractionDigits: 4,
    });
}
