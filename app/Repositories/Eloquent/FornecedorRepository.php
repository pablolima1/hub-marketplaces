<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Fornecedor;
use App\Models\FornecedorProduto;
use App\Repositories\Contracts\FornecedorRepositoryInterface;
use Illuminate\Support\Collection;

/**
 * Implementação Eloquent. Sem regra de negócio aqui.
 */
final class FornecedorRepository implements FornecedorRepositoryInterface
{
    public function findByDocumento(string $cpfCnpj): ?Fornecedor
    {
        return Fornecedor::query()->where('cpf_cnpj', $cpfCnpj)->first();
    }

    public function create(array $attributes): Fornecedor
    {
        return Fornecedor::query()->create($attributes);
    }

    public function mapeamentos(Fornecedor $fornecedor, array $codigos): Collection
    {
        return FornecedorProduto::query()
            ->where('fornecedor_id', $fornecedor->id)
            ->whereIn('codigo', $codigos)
            ->with('sku.produto')
            ->get()
            ->keyBy('codigo')
            ->toBase();
    }

    public function saveMapeamento(Fornecedor $fornecedor, string $codigo, int $skuId, int $fator): void
    {
        FornecedorProduto::query()->updateOrCreate(
            ['fornecedor_id' => $fornecedor->id, 'codigo' => $codigo],
            ['sku_id' => $skuId, 'fator' => $fator],
        );
    }
}
