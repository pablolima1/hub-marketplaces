import { useCallback, useRef, useState } from 'react';
import { onlyDigits } from '@/lib/formatters';

export type EnderecoViaCep = {
    cep: string;
    logradouro: string;
    complemento: string;
    bairro: string;
    cidade: string;
    uf: App.Enums.Uf;
};

type ViaCepResponse = {
    cep: string;
    logradouro: string;
    complemento: string;
    bairro: string;
    localidade: string;
    uf: App.Enums.Uf;
    erro?: boolean | string;
};

/**
 * Busca de endereço pelo CEP na API pública do ViaCEP (chamada direto do navegador,
 * sem passar pelo servidor). Retorna `null` se o CEP não existir ou a API falhar.
 */
export function useViaCep() {
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const controllerRef = useRef<AbortController | null>(null);

    const buscar = useCallback(
        async (cep: string): Promise<EnderecoViaCep | null> => {
            const digits = onlyDigits(cep);

            if (digits.length !== 8) {
                return null;
            }

            controllerRef.current?.abort();
            const controller = new AbortController();
            controllerRef.current = controller;
            const timeout = setTimeout(() => controller.abort(), 8000);

            setLoading(true);
            setError(null);

            try {
                const response = await fetch(
                    `https://viacep.com.br/ws/${digits}/json/`,
                    { signal: controller.signal },
                );

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const data = (await response.json()) as ViaCepResponse;

                if (data.erro) {
                    setError('CEP não encontrado.');

                    return null;
                }

                return {
                    cep: onlyDigits(data.cep),
                    logradouro: data.logradouro,
                    complemento: data.complemento,
                    bairro: data.bairro,
                    cidade: data.localidade,
                    uf: data.uf,
                };
            } catch (exception) {
                if (
                    !(exception instanceof DOMException) ||
                    exception.name !== 'AbortError' ||
                    controllerRef.current === controller
                ) {
                    setError(
                        'Não foi possível buscar o CEP. Preencha o endereço manualmente.',
                    );
                }

                return null;
            } finally {
                clearTimeout(timeout);

                if (controllerRef.current === controller) {
                    setLoading(false);
                }
            }
        },
        [],
    );

    return { buscar, loading, error };
}
