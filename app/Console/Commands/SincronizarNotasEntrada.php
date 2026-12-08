<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\NotaEntradaSincronizacaoService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('nfe:sincronizar')]
#[Description('Busca na SEFAZ as NF-e de entrada emitidas contra o CNPJ do certificado digital')]
final class SincronizarNotasEntrada extends Command
{
    public function handle(NotaEntradaSincronizacaoService $sincronizacao): int
    {
        $resultado = $sincronizacao->sincronizar();

        if (! $resultado['executou']) {
            $this->components->info($resultado['mensagem']);

            return self::SUCCESS;
        }

        $this->components->info(sprintf(
            '%d documento(s) gravado(s), %d ciência(s) registrada(s). SEFAZ: %s',
            $resultado['documentos'],
            $resultado['ciencias'],
            $resultado['mensagem'],
        ));

        return self::SUCCESS;
    }
}
