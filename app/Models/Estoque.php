<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EstoqueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Saldo atual de um SKU em um depósito. É um "cache" do histórico em `movimentacoes_estoque`.
 *
 * @property int $id
 * @property int $sku_id
 * @property int $deposito_id
 * @property int $quantidade_fisica
 * @property int $quantidade_reservada
 * @property-read int $quantidade_disponivel
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Sku $sku
 * @property-read Deposito $deposito
 */
#[Fillable(['sku_id', 'deposito_id', 'quantidade_fisica', 'quantidade_reservada'])]
final class Estoque extends Model
{
    /** @use HasFactory<EstoqueFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'quantidade_fisica' => 0,
        'quantidade_reservada' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantidade_fisica' => 'integer',
            'quantidade_reservada' => 'integer',
        ];
    }

    /**
     * Física menos reservada. Pode ser negativa se houve venda acima do saldo.
     *
     * @return Attribute<int, never>
     */
    protected function quantidadeDisponivel(): Attribute
    {
        return Attribute::get(fn (): int => $this->quantidade_fisica - $this->quantidade_reservada);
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
}
