<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Colunas pelas quais a listagem de kits pode ser ordenada.
 */
#[TypeScript]
enum KitOrdenacao: string
{
    case Nome = 'nome';
    case Codigo = 'codigo';
    case CriadoEm = 'created_at';
}
