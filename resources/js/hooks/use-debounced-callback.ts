import { useEffect, useMemo, useRef } from 'react';

/**
 * Retorna uma versão "debounced" do callback (útil para busca enquanto digita).
 */
export function useDebouncedCallback<Args extends unknown[]>(
    callback: (...args: Args) => void,
    delay = 400,
): (...args: Args) => void {
    const callbackRef = useRef(callback);
    const timeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(() => {
        callbackRef.current = callback;
    }, [callback]);

    useEffect(
        () => () => {
            if (timeoutRef.current) {
                clearTimeout(timeoutRef.current);
            }
        },
        [],
    );

    return useMemo(
        () =>
            (...args: Args) => {
                if (timeoutRef.current) {
                    clearTimeout(timeoutRef.current);
                }

                timeoutRef.current = setTimeout(
                    () => callbackRef.current(...args),
                    delay,
                );
            },
        [delay],
    );
}
