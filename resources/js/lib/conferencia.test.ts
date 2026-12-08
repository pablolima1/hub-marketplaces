import { describe, expect, it } from 'vite-plus/test';
import {
    custoPorUnidade,
    formatQuantidade,
    unidadesDoItem,
} from './conferencia';

describe('unidadesDoItem', () => {
    it('multiplica a quantidade da nota pelo fator', () => {
        expect(unidadesDoItem('2.0000', 12)).toBe(24);
        expect(unidadesDoItem('3', 1)).toBe(3);
    });

    it('aceita fração que vira inteiro com o fator', () => {
        expect(unidadesDoItem('0.5000', 2)).toBe(1);
    });

    it('recusa quantidade fracionada, zero ou inválida', () => {
        expect(unidadesDoItem('2.5000', 1)).toBeNull();
        expect(unidadesDoItem('0', 1)).toBeNull();
        expect(unidadesDoItem('abc', 1)).toBeNull();
    });
});

describe('custoPorUnidade', () => {
    it('divide o custo total pelas unidades, arredondando', () => {
        expect(custoPorUnidade(10000, 3)).toBe(3333);
        expect(custoPorUnidade(10000, 0)).toBe(0);
    });
});

describe('formatQuantidade', () => {
    it('mostra a quantidade no formato brasileiro, sem zeros à toa', () => {
        expect(formatQuantidade('2.0000')).toBe('2');
        expect(formatQuantidade('2.5000')).toBe('2,5');
    });
});
