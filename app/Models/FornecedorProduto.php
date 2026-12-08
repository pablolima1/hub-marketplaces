<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Código do produto na nota do fornecedor → SKU do catálogo, com o fator de conversão de unidade.
 *
 * @property int $id
 * @property int $fornecedor_id
 * @property string $codigo
 * @property int $sku_id
 * @property int $fator
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Sku $sku
 */
#[Table('fornecedor_produtos')]
#[Fillable(['fornecedor_id', 'codigo', 'sku_id', 'fator'])]
final class FornecedorProduto extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fator' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Sku, $this>
     */
    public function sku(): BelongsTo
    {
        return $this->belongsTo(Sku::class);
    }
}
