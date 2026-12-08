<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum MovimentacaoEstoqueTipo: string
{
    case Entrada = 'entrada';
    case Venda = 'venda';
    case Cancelamento = 'cancelamento';
    case Devolucao = 'devolucao';
    case Ajuste = 'ajuste';

    public function label(): string
    {
        return match ($this) {
            self::Entrada => 'Entrada',
            self::Venda => 'Venda',
            self::Cancelamento => 'Cancelamento de venda',
            self::Devolucao => 'Devolução',
            self::Ajuste => 'Ajuste',
        };
    }

    /**
     * Opções para selects no front.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }
}
