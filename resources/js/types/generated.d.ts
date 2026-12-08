declare namespace App {
namespace Data {
export type CertificadoDigitalData = {
cnpj: string,
titular: string,
uf: App.Enums.Uf,
valido_ate: string,
ultima_consulta_em: string | null,
proxima_consulta_em: string | null,
ultima_mensagem: string | null,
};
export type ClienteData = {
id: number,
nome: string,
cpf_cnpj: string,
telefone: string | null,
email: string | null,
cep: string | null,
logradouro: string | null,
numero: string | null,
complemento: string | null,
bairro: string | null,
cidade: string | null,
uf: App.Enums.Uf | null,
status: App.Enums.ClienteStatus,
created_at: string,
};
export type ClienteFiltrosData = {
busca: string | null,
status: App.Enums.ClienteStatus | null,
ordenar: App.Enums.ClienteOrdenacao,
direcao: App.Enums.SortDirection,
};
export type ClienteFormData = {
nome: string,
cpf_cnpj: string,
telefone: string | null,
email: string | null,
cep: string | null,
logradouro: string | null,
numero: string | null,
complemento: string | null,
bairro: string | null,
cidade: string | null,
uf: App.Enums.Uf | null,
status: App.Enums.ClienteStatus,
};
export type KitComponenteData = {
sku: App.Data.SkuOpcaoData,
quantidade: number,
};
export type KitComponenteFormData = {
sku_id: number,
quantidade: number,
};
export type KitData = {
id: number,
codigo: string,
nome: string,
ativo: boolean,
composicao: string,
custo: number,
preco_referencia: number | null,
disponivel: number,
created_at: string,
};
export type KitDetalheData = {
id: number,
nome: string,
descricao: string | null,
codigo: string,
gtin: string | null,
preco_referencia: number | null,
peso_gramas: number | null,
altura_cm: string | null,
largura_cm: string | null,
comprimento_cm: string | null,
ativo: boolean,
componentes: App.Data.KitComponenteData[],
};
export type KitFiltrosData = {
busca: string | null,
status: App.Enums.ProdutoStatus | null,
ordenar: App.Enums.KitOrdenacao,
direcao: App.Enums.SortDirection,
};
export type KitFormData = {
nome: string,
descricao: string | null,
codigo: string,
gtin: string | null,
preco_referencia: number | null,
peso_gramas: number | null,
altura_cm: string | null,
largura_cm: string | null,
comprimento_cm: string | null,
ativo: boolean,
componentes: App.Data.KitComponenteFormData[],
};
export type NotaConferenciaData = {
nota: App.Data.NotaEntradaData,
itens: App.Data.NotaItemConferenciaData[],
};
export type NotaEntradaData = {
id: number,
chave: string,
emitente_cnpj: string,
emitente_nome: string,
numero: number,
serie: number,
emitida_em: string,
valor_total: number,
situacao: App.Enums.NotaEntradaSituacao,
};
export type NotaEntradaFiltrosData = {
busca: string | null,
situacao: App.Enums.NotaEntradaSituacao | null,
};
export type NotaItemConferenciaData = {
numero: number,
codigo: string,
descricao: string,
gtin: string | null,
unidade: string,
quantidade: string,
custo_total: number,
sku: App.Data.SkuOpcaoData | null,
fator: number,
sugestao: string | null,
};
export type ProdutoData = {
id: number,
nome: string,
marca: string | null,
ativo: boolean,
skus_count: number,
estoque_total: number,
codigos: string,
created_at: string,
};
export type ProdutoDetalheData = {
id: number,
nome: string,
descricao: string | null,
marca: string | null,
ativo: boolean,
skus: App.Data.SkuData[],
};
export type ProdutoFiltrosData = {
busca: string | null,
status: App.Enums.ProdutoStatus | null,
ordenar: App.Enums.ProdutoOrdenacao,
direcao: App.Enums.SortDirection,
};
export type ProdutoFormData = {
nome: string,
descricao: string | null,
marca: string | null,
ativo: boolean,
skus: App.Data.SkuFormData[],
};
export type RecebimentoItemFormData = {
numero: number,
sku_id: number | null,
fator: number,
ignorar: boolean,
};
export type RecebimentoNotaFormData = {
itens: App.Data.RecebimentoItemFormData[],
};
export type SkuData = {
id: number,
codigo: string,
nome_variacao: string | null,
gtin: string | null,
preco_referencia: number | null,
custo_medio: number,
estoque_minimo: number,
estoque_total: number,
peso_gramas: number | null,
altura_cm: string | null,
largura_cm: string | null,
comprimento_cm: string | null,
ativo: boolean,
tem_movimentacoes: boolean,
};
export type SkuFormData = {
id: number | null,
codigo: string,
nome_variacao: string | null,
gtin: string | null,
preco_referencia: number | null,
estoque_minimo: number,
peso_gramas: number | null,
altura_cm: string | null,
largura_cm: string | null,
comprimento_cm: string | null,
ativo: boolean,
};
export type SkuOpcaoData = {
id: number,
codigo: string,
descricao: string,
custo_medio: number,
disponivel: number,
ativo: boolean,
};
export type UserData = {
id: number,
name: string,
email: string,
avatar: string | null,
email_verified_at: string | null,
created_at: string,
};
}
namespace Enums {
export type ClienteOrdenacao = 'nome' | 'cidade' | 'created_at';
export type ClienteStatus = 'ativo' | 'inativo';
export type CompraStatus = 'rascunho' | 'recebida' | 'cancelada';
export type DepositoTipo = 'proprio' | 'fulfillment';
export type KitOrdenacao = 'nome' | 'codigo' | 'created_at';
export type MovimentacaoEstoqueTipo = 'entrada' | 'venda' | 'cancelamento' | 'devolucao' | 'ajuste';
export type NotaEntradaSituacao = 'resumo' | 'disponivel' | 'importada' | 'ignorada' | 'cancelada';
export type ProdutoOrdenacao = 'nome' | 'marca' | 'created_at';
export type ProdutoStatus = 'ativo' | 'inativo';
export type SortDirection = 'asc' | 'desc';
export type Uf = 'AC' | 'AL' | 'AP' | 'AM' | 'BA' | 'CE' | 'DF' | 'ES' | 'GO' | 'MA' | 'MT' | 'MS' | 'MG' | 'PA' | 'PB' | 'PR' | 'PE' | 'PI' | 'RJ' | 'RN' | 'RS' | 'RO' | 'RR' | 'SC' | 'SP' | 'SE' | 'TO';
}
}
declare namespace Illuminate {
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
declare namespace Spatie {
namespace LaravelData {
export type CursorPaginatedDataCollection<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type PaginatedDataCollection<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
}
