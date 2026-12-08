import { useHttp } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import SkuBuscaController from '@/actions/App/Http/Controllers/SkuBuscaController';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useDebouncedCallback } from '@/hooks/use-debounced-callback';

type SkuOpcao = App.Data.SkuOpcaoData;

type Props = {
    id: string;
    /** SKUs já escolhidos (não aparecem nos resultados). */
    excluir: number[];
    onSelect: (sku: SkuOpcao) => void;
    'aria-invalid'?: boolean;
};

/**
 * Busca de SKUs simples (código, GTIN ou nome do produto): componentes de kit, itens de nota etc.
 * Os resultados aparecem logo abaixo do campo, como lista de toque (funciona bem no celular).
 */
export function SkuPicker({ id, excluir, onSelect, ...props }: Props) {
    const [busca, setBusca] = useState('');
    const [resultados, setResultados] = useState<SkuOpcao[] | null>(null);
    const http = useHttp<Record<string, never>, SkuOpcao[]>({});

    const buscar = useDebouncedCallback((termo: string) => {
        if (termo.trim().length < 2) {
            setResultados(null);

            return;
        }

        void http
            .get(SkuBuscaController.url({ query: { busca: termo.trim() } }))
            .then(setResultados)
            .catch(() => setResultados([]));
    }, 300);

    const visiveis = resultados?.filter((sku) => !excluir.includes(sku.id));

    const escolher = (sku: SkuOpcao) => {
        onSelect(sku);
        setBusca('');
        setResultados(null);
    };

    return (
        <div className="space-y-2">
            <div className="relative">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    id={id}
                    type="search"
                    inputMode="search"
                    autoComplete="off"
                    value={busca}
                    onChange={(event) => {
                        setBusca(event.target.value);
                        buscar(event.target.value);
                    }}
                    placeholder="Buscar SKU por código, GTIN ou nome"
                    className="pr-9 pl-9"
                    {...props}
                />
                {http.processing && (
                    <Spinner className="absolute top-1/2 right-3 -translate-y-1/2" />
                )}
            </div>

            {visiveis && (
                <ul
                    className="max-h-72 divide-y overflow-y-auto rounded-lg border"
                    aria-label="Resultados da busca"
                >
                    {visiveis.length === 0 ? (
                        <li className="p-3 text-sm text-muted-foreground">
                            Nenhum SKU encontrado.
                        </li>
                    ) : (
                        visiveis.map((sku) => (
                            <li key={sku.id}>
                                <button
                                    type="button"
                                    onClick={() => escolher(sku)}
                                    className="flex min-h-11 w-full items-center gap-3 p-3 text-left hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="flex items-center gap-2 text-sm font-medium">
                                            <span className="truncate">
                                                {sku.codigo}
                                            </span>
                                            {!sku.ativo && (
                                                <Badge variant="secondary">
                                                    Inativo
                                                </Badge>
                                            )}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {sku.descricao} · Disponível:{' '}
                                            {sku.disponivel}
                                        </p>
                                    </div>
                                    <Plus className="size-4 shrink-0 text-muted-foreground" />
                                </button>
                            </li>
                        ))
                    )}
                </ul>
            )}
        </div>
    );
}
