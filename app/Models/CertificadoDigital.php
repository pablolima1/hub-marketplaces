<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CertificadoDigitalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Certificado digital A1 da empresa, usado para consultar e manifestar NF-e na SEFAZ.
 * O arquivo e a senha ficam criptografados com a APP_KEY e nunca são enviados ao front.
 *
 * @property int $id
 * @property string $cnpj
 * @property string $titular
 * @property string $uf
 * @property CarbonImmutable $valido_ate
 * @property string $pfx Conteúdo do .pfx em base64
 * @property string $senha
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('certificados_digitais')]
#[Fillable(['cnpj', 'titular', 'uf', 'valido_ate', 'pfx', 'senha'])]
#[Hidden(['pfx', 'senha'])]
final class CertificadoDigital extends Model
{
    /** @use HasFactory<CertificadoDigitalFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valido_ate' => 'datetime',
            'pfx' => 'encrypted',
            'senha' => 'encrypted',
        ];
    }
}
