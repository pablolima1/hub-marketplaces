/** Componente de kit com o que importa para os cálculos de prévia no formulário. */
export type ComponenteCalculo = {
    quantidade: number;
    custo_medio: number;
    disponivel: number;
};

/** Custo do kit em centavos: soma do custo médio de cada componente × quantidade no kit. */
export function custoDoKit(componentes: ComponenteCalculo[]): number {
    return componentes.reduce(
        (total, componente) =>
            total + componente.custo_medio * componente.quantidade,
        0,
    );
}

/**
 * Quantos kits completos dá para montar com o disponível dos componentes.
 * Mesma regra do backend (EstoqueService::disponivelDosKits): nunca negativo, 0 sem componentes.
 */
export function kitsDisponiveis(componentes: ComponenteCalculo[]): number {
    if (componentes.length === 0) {
        return 0;
    }

    const possiveis = componentes.map((componente) =>
        componente.quantidade > 0
            ? Math.floor(componente.disponivel / componente.quantidade)
            : 0,
    );

    return Math.max(0, Math.min(...possiveis));
}
