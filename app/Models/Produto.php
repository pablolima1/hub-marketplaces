<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ProdutoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Produto "pai", independente de marketplace. O que se vende e tem estoque são os SKUs.
 *
 * @property int $id
 * @property string $nome
 * @property string|null $descricao
 * @property string|null $marca
 * @property bool $ativo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Sku> $skus
 * @property-read Collection<int, Estoque> $estoques
 */
#[Fillable(['nome', 'descricao', 'marca', 'ativo'])]
final class Produto extends Model
{
    /** @use HasFactory<ProdutoFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Sku, $this>
     */
    public function skus(): HasMany
    {
        return $this->hasMany(Sku::class);
    }

    /**
     * Saldos de todos os SKUs do produto.
     *
     * @return HasManyThrough<Estoque, Sku, $this>
     */
    public function estoques(): HasManyThrough
    {
        return $this->hasManyThrough(Estoque::class, Sku::class);
    }
}
