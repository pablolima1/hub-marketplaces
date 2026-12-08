<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\DigitsOnlyCast;
use App\Casts\DocumentoCast;
use Carbon\CarbonImmutable;
use Database\Factories\FornecedorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nome
 * @property string|null $cpf_cnpj
 * @property string|null $telefone
 * @property string|null $email
 * @property string|null $observacoes
 * @property bool $ativo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Compra> $compras
 */
#[Table('fornecedores')]
#[Fillable(['nome', 'cpf_cnpj', 'telefone', 'email', 'observacoes', 'ativo'])]
final class Fornecedor extends Model
{
    /** @use HasFactory<FornecedorFactory> */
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
            'cpf_cnpj' => DocumentoCast::class,
            'telefone' => DigitsOnlyCast::class,
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Compra, $this>
     */
    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }
}
