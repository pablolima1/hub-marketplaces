<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Até onde a distribuição de DF-e já foi lida para um CNPJ (continua valendo quando o certificado é renovado).
 *
 * @property int $id
 * @property string $cnpj
 * @property int $ultimo_nsu
 * @property int $maximo_nsu
 * @property CarbonImmutable|null $ultima_consulta_em
 * @property CarbonImmutable|null $proxima_consulta_em
 * @property string|null $ultimo_status
 * @property string|null $ultima_mensagem
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('dfe_sincronizacoes')]
#[Fillable(['cnpj', 'ultimo_nsu', 'maximo_nsu', 'ultima_consulta_em', 'proxima_consulta_em', 'ultimo_status', 'ultima_mensagem'])]
final class DfeSincronizacao extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ultimo_nsu' => 0,
        'maximo_nsu' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ultimo_nsu' => 'integer',
            'maximo_nsu' => 'integer',
            'ultima_consulta_em' => 'datetime',
            'proxima_consulta_em' => 'datetime',
        ];
    }
}
