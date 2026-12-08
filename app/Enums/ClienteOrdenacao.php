<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Colunas pelas quais a listagem de clientes pode ser ordenada.
 */
#[TypeScript]
enum ClienteOrdenacao: string
{
    case Nome = 'nome';
    case Cidade = 'cidade';
    case CriadoEm = 'created_at';
}
