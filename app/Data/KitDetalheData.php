<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * Kit na tela de edição. Tipo TS: App.Data.KitDetalheData
 */
final class KitDetalheData extends Data
{
    /**
     * @param  list<KitComponenteData>  $componentes
     */
    public function __construct(
        public int $id,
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
        #[DataCollectionOf(KitComponenteData::class)]
        public array $componentes,
    ) {}
}
