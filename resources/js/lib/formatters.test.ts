import { describe, expect, it } from 'vite-plus/test';
import {
    formatCep,
    formatCnpj,
    formatCpf,
    formatCpfCnpj,
    formatMoney,
    formatTelefone,
    isCnpj,
    isCpf,
    parseMoney,
} from './formatters';

describe('CPF', () => {
    it('formata de forma progressiva', () => {
        expect(formatCpf('529')).toBe('529');
        expect(formatCpf('5299')).toBe('529.9');
        expect(formatCpf('52998224725')).toBe('529.982.247-25');
        expect(formatCpf('529982247259999')).toBe('529.982.247-25');
    });

    it('valida', () => {
        expect(isCpf('529.982.247-25')).toBe(true);
        expect(isCpf('529.982.247-24')).toBe(false);
        expect(isCpf('111.111.111-11')).toBe(false);
    });
});

describe('CNPJ', () => {
    it('formata numérico e alfanumérico', () => {
        expect(formatCnpj('11222333000181')).toBe('11.222.333/0001-81');
        expect(formatCnpj('12abc34501de35')).toBe('12.ABC.345/01DE-35');
    });

    it('valida numérico e alfanumérico', () => {
        expect(isCnpj('11.222.333/0001-81')).toBe(true);
        expect(isCnpj('12.ABC.345/01DE-35')).toBe(true);
        expect(isCnpj('12.ABC.345/01DE-36')).toBe(false);
        expect(isCnpj('00.000.000/0000-00')).toBe(false);
    });

    it('CPF/CNPJ escolhe a máscara pelo tamanho', () => {
        expect(formatCpfCnpj('52998224725')).toBe('529.982.247-25');
        expect(formatCpfCnpj('11222333000181')).toBe('11.222.333/0001-81');
    });
});

describe('telefone e CEP', () => {
    it('formata celular e fixo', () => {
        expect(formatTelefone('11912345678')).toBe('(11) 91234-5678');
        expect(formatTelefone('1132345678')).toBe('(11) 3234-5678');
        expect(formatTelefone('11')).toBe('(11');
    });

    it('formata CEP', () => {
        expect(formatCep('01310100')).toBe('01310-100');
    });
});

describe('dinheiro', () => {
    it('formata centavos', () => {
        expect(formatMoney(123456)).toBe('R$ 1.234,56');
        expect(formatMoney(5)).toBe('R$ 0,05');
        expect(formatMoney(123456, { withSymbol: false })).toBe('1.234,56');
    });

    it('converte texto em centavos', () => {
        expect(parseMoney('R$ 1.234,56')).toBe(123456);
        expect(parseMoney('1234.56')).toBe(123456);
        expect(parseMoney('1.234')).toBe(123400);
        expect(parseMoney('')).toBeNull();
        expect(parseMoney('abc')).toBeNull();
    });
});
