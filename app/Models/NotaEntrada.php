<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotaEntradaSituacao;
use Carbon\CarbonImmutable;
use Database\Factories\NotaEntradaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * NF-e emitida contra o CNPJ da empresa (compra de fornecedor).
 *
 * @property int $id
 * @property string $chave
 * @property int|null $nsu
 * @property string $emitente_cnpj
 * @property string $emitente_nome
 * @property int $numero
 * @property int $serie
 * @property CarbonImmutable $emitida_em
 * @property int $valor_total Centavos
 * @property NotaEntradaSituacao $situacao
 * @property string $origem sefaz | upload
 * @property CarbonImmutable|null $ciencia_em
 * @property string|null $xml
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('notas_entrada')]
#[Fillable([
    'chave', 'nsu', 'emitente_cnpj', 'emitente_nome', 'numero', 'serie', 'emitida_em', 'valor_total',
    'situacao', 'origem', 'ciencia_em', 'xml',
])]
#[Hidden(['xml'])]
final class NotaEntrada extends Model
{
    /** @use HasFactory<NotaEntradaFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'origem' => 'sefaz',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nsu' => 'integer',
            'numero' => 'integer',
            'serie' => 'integer',
            'emitida_em' => 'datetime',
            'valor_total' => 'integer',
            'situacao' => NotaEntradaSituacao::class,
            'ciencia_em' => 'datetime',
        ];
    }
}
