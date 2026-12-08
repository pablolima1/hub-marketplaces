<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * Dados de entrada para criar/atualizar um produto com suas variações (SKUs).
 *
 * Criado a partir de ProdutoRequest::toData(). Também tipa o formulário no front: App.Data.ProdutoFormData
 */
final class ProdutoFormData extends Data
{
    /**
     * @param  list<SkuFormData>  $skus
     */
    public function __construct(
        public string $nome,
        public ?string $descricao,
        public ?string $marca,
        public bool $ativo,
        #[DataCollectionOf(SkuFormData::class)]
        public array $skus,
    ) {}

    /**
     * Atributos do produto (sem os SKUs) para preencher o Model.
     *
     * @return array<string, mixed>
     */
    public function toModelAttributes(): array
    {
        return [
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'marca' => $this->marca,
            'ativo' => $this->ativo,
        ];
    }
}
