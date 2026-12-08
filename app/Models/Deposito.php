<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DepositoTipo;
use Carbon\CarbonImmutable;
use Database\Factories\DepositoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Local físico do estoque. Hoje há só o "Próprio"; fulfillment (ex.: Mercado Livre Full) entra como outro depósito.
 *
 * @property int $id
 * @property string $nome
 * @property DepositoTipo $tipo
 * @property bool $padrao
 * @property bool $ativo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Estoque> $estoques
 */
#[Fillable(['nome', 'tipo', 'padrao', 'ativo'])]
final class Deposito extends Model
{
    /** @use HasFactory<DepositoFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tipo' => 'proprio',
        'padrao' => false,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => DepositoTipo::class,
            'padrao' => 'boolean',
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Estoque, $this>
     */
    public function estoques(): HasMany
    {
        return $this->hasMany(Estoque::class);
    }
}
