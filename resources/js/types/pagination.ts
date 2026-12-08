/**
 * Paginação no formato do laravel-data (`Data::collect($paginator, PaginatedDataCollection::class)`):
 * `{ data, links, meta }`.
 */
export type Paginated<T> = Spatie.LaravelData.PaginatedDataCollection<
    number,
    T
>;

export type PaginationMeta = Paginated<unknown>['meta'];

/** Opção de select vinda do backend (ex.: ClienteStatus::options()). */
export type SelectOption<V extends string = string> = {
    value: V;
    label: string;
};
