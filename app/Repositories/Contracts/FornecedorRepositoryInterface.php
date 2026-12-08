<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Fornecedor;
use App\Models\FornecedorProduto;
use App\Repositories\Eloquent\FornecedorRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Fornecedores e a memória "código do produto na nota → SKU".
 */
#[Bind(FornecedorRepository::class)]
interface FornecedorRepositoryInterface
{
    public function findByDocumento(string $cpfCnpj): ?Fornecedor;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Fornecedor;

    /**
     * Memória dos códigos informados, indexada pelo código, com `sku.produto` carregado.
     *
     * @param  list<string>  $codigos
     * @return Collection<string, FornecedorProduto>
     */
    public function mapeamentos(Fornecedor $fornecedor, array $codigos): Collection;

    public function saveMapeamento(Fornecedor $fornecedor, string $codigo, int $skuId, int $fator): void;
}
