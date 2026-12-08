<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum DepositoTipo: string
{
    case Proprio = 'proprio';
    case Fulfillment = 'fulfillment';

    public function label(): string
    {
        return match ($this) {
            self::Proprio => 'Próprio',
            self::Fulfillment => 'Fulfillment',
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
