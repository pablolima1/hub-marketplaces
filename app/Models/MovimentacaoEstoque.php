<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MovimentacaoEstoqueTipo;
use Carbon\CarbonImmutable;
use Database\Factories\MovimentacaoEstoqueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Histórico imutável de entradas e saídas de estoque (livro-razão). Nunca é editado, só inserido.
 *
 * @property int $id
 * @property int $sku_id
 * @property int $deposito_id
 * @property MovimentacaoEstoqueTipo $tipo
 * @property int $quantidade Positivo entra, negativo sai
 * @property int $saldo_apos
 * @property int|null $custo_unitario Centavos
 * @property string|null $origem_type
 * @property int|null $origem_id
 * @property int|null $user_id
 * @property string|null $observacao
 * @property CarbonImmutable $created_at
 * @property-read Sku $sku
 * @property-read Deposito $deposito
 * @property-read Model|null $origem
 * @property-read User|null $user
 */
#[Table('movimentacoes_estoque')]
#[Fillable([
    'sku_id', 'deposito_id', 'tipo', 'quantidade', 'saldo_apos', 'custo_unitario',
    'origem_type', 'origem_id', 'user_id', 'observacao',
])]
final class MovimentacaoEstoque extends Model
{
    /** @use HasFactory<MovimentacaoEstoqueFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => MovimentacaoEstoqueTipo::class,
            'quantidade' => 'integer',
            'saldo_apos' => 'integer',
            'custo_unitario' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Sku, $this>
     */
    public function sku(): BelongsTo
    {
        return $this->belongsTo(Sku::class);
    }

    /**
     * @return BelongsTo<Deposito, $this>
     */
    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class);
    }

    /**
     * Documento que gerou a movimentação (item de compra, item de pedido...).
     *
     * @return MorphTo<Model, $this>
     */
    public function origem(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
