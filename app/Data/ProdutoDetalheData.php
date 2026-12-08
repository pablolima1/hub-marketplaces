<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Produto;
use App\Models\Sku;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * Produto na tela de edição, com os SKUs simples (kits ficam de fora). Tipo TS: App.Data.ProdutoDetalheData
 */
final class ProdutoDetalheData extends Data
{
    /**
     * @param  list<SkuData>  $skus
     */
    public function __construct(
        public int $id,
        public string $nome,
        public ?string $descricao,
        public ?string $marca,
        public bool $ativo,
        #[DataCollectionOf(SkuData::class)]
        public array $skus,
    ) {}

    public static function fromModel(Produto $produto): self
    {
        return new self(
            id: $produto->id,
            nome: $produto->nome,
            descricao: $produto->descricao,
            marca: $produto->marca,
            ativo: $produto->ativo,
            skus: array_values($produto->skus->map(fn (Sku $sku): SkuData => SkuData::fromModel($sku))->all()),
        );
    }
}
