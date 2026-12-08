<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NotaEntradaSituacao;
use App\Models\CertificadoDigital;
use App\Models\DfeSincronizacao;
use App\Repositories\Contracts\CertificadoDigitalRepositoryInterface;
use App\Repositories\Contracts\NotaEntradaRepositoryInterface;
use App\Services\Contracts\SefazClientInterface;
use App\Support\NfeXml;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

/**
 * Busca na SEFAZ as NF-e emitidas contra o CNPJ do certificado (distribuição de DF-e) e registra a
 * Ciência da Operação nos resumos, para o XML completo ficar disponível na consulta seguinte.
 *
 * Roda pelo agendador (routes/console.php) ou pelo botão "Consultar agora". A SEFAZ bloqueia quem consulta
 * de novo logo após "nenhum documento", então a próxima consulta só é liberada depois do intervalo configurado.
 */
final class NotaEntradaSincronizacaoService
{
    private const string STATUS_DOCUMENTOS = '138';

    /** Evento registrado (135) ou já registrado antes (573, duplicidade). */
    private const array STATUS_CIENCIA_OK = ['135', '573'];

    private const int CIENCIAS_POR_EXECUCAO = 20;

    public function __construct(
        private readonly CertificadoDigitalRepositoryInterface $certificadoRepository,
        private readonly NotaEntradaRepositoryInterface $notaRepository,
        private readonly SefazClientInterface $sefaz,
    ) {}

    /**
     * @return array{executou: bool, mensagem: string, documentos: int, ciencias: int}
     */
    public function sincronizar(): array
    {
        $certificado = $this->certificadoRepository->current();

        if ($certificado === null) {
            return $this->resultado(false, 'Cadastre o certificado digital para buscar as notas.');
        }

        if ($certificado->valido_ate->isPast()) {
            return $this->resultado(false, 'O certificado digital está vencido.');
        }

        $sincronizacao = $this->certificadoRepository->sincronizacaoFor($certificado->cnpj);

        if ($sincronizacao->proxima_consulta_em?->isFuture()) {
            return $this->resultado(false, 'A SEFAZ só libera uma nova consulta às '.$sincronizacao->proxima_consulta_em->format('H:i').'.');
        }

        $lock = Cache::lock('nfe-sincronizacao', 600);

        if (! $lock->get()) {
            return $this->resultado(false, 'Já existe uma consulta em andamento.');
        }

        try {
            $documentos = $this->lerDistribuicao($certificado, $sincronizacao);
            $ciencias = config()->boolean('nfe.ciencia_automatica') ? $this->registrarCiencias($certificado) : 0;
        } finally {
            $lock->release();
        }

        return $this->resultado(true, (string) $sincronizacao->ultima_mensagem, $documentos, $ciencias);
    }

    /**
     * Lê as páginas da distribuição a partir do último NSU, gravando cada documento.
     */
    private function lerDistribuicao(CertificadoDigital $certificado, DfeSincronizacao $sincronizacao): int
    {
        $total = 0;

        for ($pagina = 0; $pagina < config()->integer('nfe.max_paginas_por_execucao'); $pagina++) {
            try {
                $resposta = $this->sefaz->distribuicao($certificado, $sincronizacao->ultimo_nsu);
            } catch (RuntimeException $erro) {
                $this->certificadoRepository->updateSincronizacao($sincronizacao, [
                    'ultima_consulta_em' => now(),
                    'ultimo_status' => null,
                    'ultima_mensagem' => mb_substr($erro->getMessage(), 0, 255),
                ]);

                return $total;
            }

            DB::transaction(function () use ($resposta, $sincronizacao, &$total): void {
                foreach ($resposta['documentos'] as $documento) {
                    $total += $this->gravarDocumento($documento['nsu'], $documento['schema'], $documento['xml']) ? 1 : 0;
                }

                $temDocumentos = $resposta['status'] === self::STATUS_DOCUMENTOS;
                $terminou = ! $temDocumentos || $resposta['ultimo_nsu'] >= $resposta['maximo_nsu'];

                $this->certificadoRepository->updateSincronizacao($sincronizacao, [
                    // Sem documentos (137) ou erro (ex.: 656, consumo indevido), a SEFAZ devolve o NSU correto a usar.
                    'ultimo_nsu' => $resposta['ultimo_nsu'] > 0 ? $resposta['ultimo_nsu'] : $sincronizacao->ultimo_nsu,
                    'maximo_nsu' => $resposta['maximo_nsu'],
                    'ultima_consulta_em' => now(),
                    'proxima_consulta_em' => $terminou ? now()->addMinutes(config()->integer('nfe.intervalo_minutos')) : null,
                    'ultimo_status' => $resposta['status'],
                    'ultima_mensagem' => mb_substr($resposta['mensagem'], 0, 255),
                ]);
            });

            if ($sincronizacao->proxima_consulta_em !== null) {
                break;
            }
        }

        return $total;
    }

    /**
     * Grava um documento da distribuição. Devolve se criou ou atualizou alguma nota.
     */
    private function gravarDocumento(int $nsu, string $schema, string $xml): bool
    {
        try {
            return match (NfeXml::tipoPorSchema($schema)) {
                'resumo', 'nfe' => $this->gravarNota($nsu, $xml),
                'evento' => $this->gravarEvento($xml),
                default => false,
            };
        } catch (InvalidArgumentException $erro) {
            Log::warning('NF-e de entrada: documento ignorado', ['nsu' => $nsu, 'schema' => $schema, 'erro' => $erro->getMessage()]);

            return false;
        }
    }

    private function gravarNota(int $nsu, string $xml): bool
    {
        $cabecalho = NfeXml::cabecalho($xml);
        $nota = $this->notaRepository->findByChave($cabecalho['chave']);

        $atributos = [
            'chave' => $cabecalho['chave'],
            'nsu' => $nsu,
            'emitente_cnpj' => $cabecalho['emitente_cnpj'],
            'emitente_nome' => mb_substr($cabecalho['emitente_nome'], 0, 255),
            'numero' => $cabecalho['numero'],
            'serie' => $cabecalho['serie'],
            'emitida_em' => $cabecalho['emitida_em'],
            'valor_total' => $cabecalho['valor_total'],
        ];

        if ($nota === null) {
            $this->notaRepository->create([
                ...$atributos,
                'situacao' => match (true) {
                    $cabecalho['cancelada'] => NotaEntradaSituacao::Cancelada,
                    $cabecalho['completa'] => NotaEntradaSituacao::Disponivel,
                    default => NotaEntradaSituacao::Resumo,
                },
                'xml' => $cabecalho['completa'] ? $xml : null,
            ]);

            return true;
        }

        // O XML completo chega depois do resumo: completa a nota que estava só com o resumo.
        if ($cabecalho['completa'] && $nota->xml === null) {
            $this->notaRepository->update($nota, [
                ...$atributos,
                'xml' => $xml,
                'situacao' => $nota->situacao === NotaEntradaSituacao::Resumo ? NotaEntradaSituacao::Disponivel : $nota->situacao,
            ]);

            return true;
        }

        return false;
    }

    private function gravarEvento(string $xml): bool
    {
        $evento = NfeXml::evento($xml);

        if ($evento['tipo'] !== NfeXml::EVENTO_CANCELAMENTO) {
            return false;
        }

        $nota = $this->notaRepository->findByChave($evento['chave']);

        // Nota já importada como compra não muda sozinha: o estoque já recebeu a entrada.
        if ($nota === null || $nota->situacao === NotaEntradaSituacao::Importada) {
            return false;
        }

        $this->notaRepository->update($nota, ['situacao' => NotaEntradaSituacao::Cancelada]);

        return true;
    }

    private function registrarCiencias(CertificadoDigital $certificado): int
    {
        $registradas = 0;

        foreach ($this->notaRepository->resumosSemCiencia(self::CIENCIAS_POR_EXECUCAO) as $nota) {
            try {
                $resposta = $this->sefaz->manifestarCiencia($certificado, $nota->chave);
            } catch (RuntimeException $erro) {
                Log::warning('NF-e de entrada: falha na Ciência da Operação', ['chave' => $nota->chave, 'erro' => $erro->getMessage()]);

                break;
            }

            if (in_array($resposta['status'], self::STATUS_CIENCIA_OK, true)) {
                $this->notaRepository->update($nota, ['ciencia_em' => CarbonImmutable::now()]);
                $registradas++;
            } else {
                Log::warning('NF-e de entrada: Ciência da Operação recusada', ['chave' => $nota->chave, ...$resposta]);
            }
        }

        return $registradas;
    }

    /**
     * @return array{executou: bool, mensagem: string, documentos: int, ciencias: int}
     */
    private function resultado(bool $executou, string $mensagem, int $documentos = 0, int $ciencias = 0): array
    {
        return ['executou' => $executou, 'mensagem' => $mensagem, 'documentos' => $documentos, 'ciencias' => $ciencias];
    }
}
