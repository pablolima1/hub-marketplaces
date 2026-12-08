<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Uma única empresa: todos os usuários autenticados podem gerenciar.
 * Quando houver perfis (ex.: só o dono mexe no certificado), as regras entram aqui.
 */
final class CertificadoDigitalPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function update(User $user): bool
    {
        return true;
    }
}
