<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Colunas pelas quais a listagem de produtos pode ser ordenada.
 */
#[TypeScript]
enum ProdutoOrdenacao: string
{
    case Nome = 'nome';
    case Marca = 'marca';
    case CriadoEm = 'created_at';
}
