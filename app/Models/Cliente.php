<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\DigitsOnlyCast;
use App\Casts\DocumentoCast;
use App\Enums\ClienteStatus;
use App\Enums\Uf;
use Carbon\CarbonImmutable;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $nome
 * @property string $cpf_cnpj
 * @property string|null $telefone
 * @property string|null $email
 * @property string|null $cep
 * @property string|null $logradouro
 * @property string|null $numero
 * @property string|null $complemento
 * @property string|null $bairro
 * @property string|null $cidade
 * @property Uf|null $uf
 * @property ClienteStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'nome', 'cpf_cnpj', 'telefone', 'email', 'cep', 'logradouro', 'numero',
    'complemento', 'bairro', 'cidade', 'uf', 'status',
])]
final class Cliente extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'ativo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cpf_cnpj' => DocumentoCast::class,
            'telefone' => DigitsOnlyCast::class,
            'cep' => DigitsOnlyCast::class,
            'uf' => Uf::class,
            'status' => ClienteStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
