<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $id
 * @property int $kit_sku_id
 * @property int $componente_sku_id
 * @property int $quantidade
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
final class KitComponente extends Pivot
{
    /**
     * @var string
     */
    protected $table = 'kit_componentes';

    /**
     * @var bool
     */
    public $incrementing = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantidade' => 'integer',
        ];
    }
}
