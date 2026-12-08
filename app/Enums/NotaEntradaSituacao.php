<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Situação de uma NF-e de entrada no hub.
 */
#[TypeScript]
enum NotaEntradaSituacao: string
{
    /** Só o resumo chegou da SEFAZ; o XML completo vem depois da Ciência da Operação. */
    case Resumo = 'resumo';
    /** XML completo disponível, aguardando conferência. */
    case Disponivel = 'disponivel';
    /** Conferida e transformada em compra. */
    case Importada = 'importada';
    /** Descartada pelo usuário (ex.: nota que não é de mercadoria para revenda). */
    case Ignorada = 'ignorada';
    /** Cancelada pelo emitente. */
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Resumo => 'Aguardando XML',
            self::Disponivel => 'A conferir',
            self::Importada => 'Importada',
            self::Ignorada => 'Ignorada',
            self::Cancelada => 'Cancelada',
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
