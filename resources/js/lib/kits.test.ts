import { describe, expect, it } from 'vite-plus/test';
import { custoDoKit, kitsDisponiveis } from './kits';

describe('custoDoKit', () => {
    it('soma custo médio × quantidade de cada componente', () => {
        expect(
            custoDoKit([
                { quantidade: 2, custo_medio: 1500, disponivel: 0 },
                { quantidade: 3, custo_medio: 400, disponivel: 0 },
            ]),
        ).toBe(4200);
    });

    it('é zero sem componentes', () => {
        expect(custoDoKit([])).toBe(0);
    });
});

describe('kitsDisponiveis', () => {
    it('é limitado pelo componente que monta menos kits', () => {
        expect(
            kitsDisponiveis([
                { quantidade: 2, custo_medio: 0, disponivel: 9 },
                { quantidade: 3, custo_medio: 0, disponivel: 9 },
            ]),
        ).toBe(3);
    });

    it('nunca é negativo, mesmo com componente em saldo negativo', () => {
        expect(
            kitsDisponiveis([
                { quantidade: 1, custo_medio: 0, disponivel: -2 },
                { quantidade: 1, custo_medio: 0, disponivel: 5 },
            ]),
        ).toBe(0);
    });

    it('é zero sem componentes ou com quantidade zerada', () => {
        expect(kitsDisponiveis([])).toBe(0);
        expect(
            kitsDisponiveis([{ quantidade: 0, custo_medio: 0, disponivel: 5 }]),
        ).toBe(0);
    });
});
