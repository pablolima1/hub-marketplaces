<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * Dados de entrada para criar/atualizar um kit. Criado a partir de KitRequest::toData().
 * Também tipa o formulário no front: App.Data.KitFormData
 *
 * O kit é um produto com um único SKU marcado como kit; nome, descrição e ativo vão para o produto.
 */
final class KitFormData extends Data
{
    /**
     * @param  list<KitComponenteFormData>  $componentes
     */
    public function __construct(
        public string $nome,
        public ?string $descricao,
        public string $codigo,
        public ?string $gtin,
        public ?int $preco_referencia,
        public ?int $peso_gramas,
        public ?string $altura_cm,
        public ?string $largura_cm,
        public ?string $comprimento_cm,
        public bool $ativo,
        #[DataCollectionOf(KitComponenteFormData::class)]
        public array $componentes,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toProdutoAttributes(): array
    {
        return [
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'ativo' => $this->ativo,
        ];
    }

    /**
     * Atributos do SKU do kit. O custo do kit vem dos componentes, então o custo médio próprio fica zerado.
     *
     * @return array<string, mixed>
     */
    public function toSkuAttributes(): array
    {
        return [
            'codigo' => $this->codigo,
            'gtin' => $this->gtin,
            'kit' => true,
            'preco_referencia' => $this->preco_referencia,
            'peso_gramas' => $this->peso_gramas,
            'altura_cm' => $this->altura_cm,
            'largura_cm' => $this->largura_cm,
            'comprimento_cm' => $this->comprimento_cm,
            'ativo' => $this->ativo,
        ];
    }

    /**
     * Componentes no formato do sync() do Eloquent: sku_id => ['quantidade' => n].
     *
     * @return array<int, array{quantidade: int}>
     */
    public function componentesParaSync(): array
    {
        $sync = [];

        foreach ($this->componentes as $componente) {
            $sync[$componente->sku_id] = ['quantidade' => $componente->quantidade];
        }

        return $sync;
    }
}
