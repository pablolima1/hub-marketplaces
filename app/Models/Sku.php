<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\DigitsOnlyCast;
use Carbon\CarbonImmutable;
use Database\Factories\SkuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Unidade vendável com estoque próprio (ou kit, cujo estoque vem dos componentes).
 *
 * @property int $id
 * @property int $produto_id
 * @property string $codigo
 * @property string|null $nome_variacao
 * @property array<string, string>|null $atributos
 * @property string|null $gtin
 * @property bool $kit
 * @property int $custo_medio Centavos
 * @property int|null $preco_referencia Centavos
 * @property int $estoque_minimo
 * @property int|null $peso_gramas
 * @property string|null $altura_cm
 * @property string|null $largura_cm
 * @property string|null $comprimento_cm
 * @property bool $ativo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Produto $produto
 * @property-read Collection<int, Sku> $componentes
 * @property-read Collection<int, Sku> $kits
 * @property-read Collection<int, Estoque> $estoques
 * @property-read Collection<int, MovimentacaoEstoque> $movimentacoes
 */
#[Fillable([
    'codigo', 'nome_variacao', 'atributos', 'gtin', 'kit', 'custo_medio', 'preco_referencia',
    'estoque_minimo', 'peso_gramas', 'altura_cm', 'largura_cm', 'comprimento_cm', 'ativo',
])]
final class Sku extends Model
{
    /** @use HasFactory<SkuFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kit' => false,
        'custo_medio' => 0,
        'estoque_minimo' => 0,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'atributos' => 'array',
            'gtin' => DigitsOnlyCast::class,
            'kit' => 'boolean',
            'custo_medio' => 'integer',
            'preco_referencia' => 'integer',
            'estoque_minimo' => 'integer',
            'peso_gramas' => 'integer',
            'altura_cm' => 'decimal:2',
            'largura_cm' => 'decimal:2',
            'comprimento_cm' => 'decimal:2',
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Produto, $this>
     */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    /**
     * SKUs que compõem este kit, com a quantidade de cada um em `pivot->quantidade`.
     *
     * @return BelongsToMany<Sku, $this, KitComponente, 'pivot'>
     */
    public function componentes(): BelongsToMany
    {
        return $this->belongsToMany(Sku::class, 'kit_componentes', 'kit_sku_id', 'componente_sku_id')
            ->using(KitComponente::class)
            ->withPivot('quantidade')
            ->withTimestamps();
    }

    /**
     * Kits dos quais este SKU faz parte.
     *
     * @return BelongsToMany<Sku, $this, KitComponente, 'pivot'>
     */
    public function kits(): BelongsToMany
    {
        return $this->belongsToMany(Sku::class, 'kit_componentes', 'componente_sku_id', 'kit_sku_id')
            ->using(KitComponente::class)
            ->withPivot('quantidade')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Estoque, $this>
     */
    public function estoques(): HasMany
    {
        return $this->hasMany(Estoque::class);
    }

    /**
     * @return HasMany<MovimentacaoEstoque, $this>
     */
    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class);
    }
}
