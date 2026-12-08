declare namespace App {
namespace Data {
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
export type MovimentacaoEstoqueTipo = 'entrada' | 'venda' | 'cancelamento' | 'devolucao' | 'ajuste';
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
