<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CompraStatus;
use Carbon\CarbonImmutable;
use Database\Factories\CompraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Compra de mercadoria. Ao ser recebida, gera as entradas de estoque e recalcula o custo médio.
 *
 * @property int $id
 * @property int|null $fornecedor_id
 * @property int|null $nota_entrada_id
 * @property int $deposito_id
 * @property int|null $user_id
 * @property CarbonImmutable $data
 * @property string|null $numero_nota
 * @property CompraStatus $status
 * @property int $valor_frete Centavos
 * @property int $valor_desconto Centavos
 * @property int $valor_total Centavos
 * @property CarbonImmutable|null $recebida_em
 * @property string|null $observacoes
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Fornecedor|null $fornecedor
 * @property-read NotaEntrada|null $notaEntrada
 * @property-read Deposito $deposito
 * @property-read User|null $user
 * @property-read Collection<int, CompraItem> $itens
 */
#[Fillable([
    'fornecedor_id', 'nota_entrada_id', 'deposito_id', 'data', 'numero_nota', 'status', 'valor_frete',
    'valor_desconto', 'valor_total', 'recebida_em', 'observacoes',
])]
final class Compra extends Model
{
    /** @use HasFactory<CompraFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'rascunho',
        'valor_frete' => 0,
        'valor_desconto' => 0,
        'valor_total' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'immutable_date',
            'status' => CompraStatus::class,
            'valor_frete' => 'integer',
            'valor_desconto' => 'integer',
            'valor_total' => 'integer',
            'recebida_em' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Fornecedor, $this>
     */
    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class);
    }

    /**
     * @return BelongsTo<NotaEntrada, $this>
     */
    public function notaEntrada(): BelongsTo
    {
        return $this->belongsTo(NotaEntrada::class);
    }

    /**
     * @return BelongsTo<Deposito, $this>
     */
    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CompraItem, $this>
     */
    public function itens(): HasMany
    {
        return $this->hasMany(CompraItem::class);
    }
}
