<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NotaEntradaSituacao;
use App\Repositories\Contracts\CertificadoDigitalRepositoryInterface;
use App\Repositories\Contracts\NotaEntradaRepositoryInterface;
use App\Support\NfeXml;
use Illuminate\Database\UniqueConstraintViolationException;
use InvalidArgumentException;

/**
 * Importação manual de XML de NF-e de compra (notas antigas, fora da janela da SEFAZ, ou que não apareceram
 * na distribuição). A nota importada entra "a conferir", igual às que chegam da SEFAZ.
 */
final class NotaEntradaImportacaoService
{
    public function __construct(
        private readonly NotaEntradaRepositoryInterface $notaRepository,
        private readonly CertificadoDigitalRepositoryInterface $certificadoRepository,
    ) {}

    /**
     * Importa cada arquivo de forma independente: um arquivo com problema não impede os outros.
     *
     * @param  list<array{nome: string, conteudo: string}>  $arquivos
     * @return array{importadas: int, completadas: int, duplicadas: int, erros: array<string, string>}
     */
    public function importar(array $arquivos): array
    {
        $resultado = ['importadas' => 0, 'completadas' => 0, 'duplicadas' => 0, 'erros' => []];
        $cnpjDaEmpresa = $this->certificadoRepository->current()?->cnpj;

        foreach ($arquivos as $arquivo) {
            try {
                $situacao = $this->importarXml($arquivo['conteudo'], $cnpjDaEmpresa);
                $resultado[$situacao]++;
            } catch (InvalidArgumentException $erro) {
                $resultado['erros'][$arquivo['nome']] = $erro->getMessage();
            }
        }

        return $resultado;
    }

    /**
     * @return 'importadas'|'completadas'|'duplicadas'
     *
     * @throws InvalidArgumentException com a mensagem para o usuário (sem ponto final; vem depois do nome do arquivo)
     */
    private function importarXml(string $xml, ?string $cnpjDaEmpresa): string
    {
        try {
            $cabecalho = NfeXml::cabecalho($xml);
            $destinatario = NfeXml::destinatario($xml);
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException('não é um XML de NF-e válido');
        }

        if (! $cabecalho['completa']) {
            throw new InvalidArgumentException('é só o resumo da nota (envie o XML completo)');
        }

        // Sem certificado não sabemos o CNPJ da empresa; com ele, só aceita notas emitidas para ela.
        if ($cnpjDaEmpresa !== null && $destinatario !== $cnpjDaEmpresa) {
            throw new InvalidArgumentException('não foi emitida para o seu CNPJ');
        }

        $nota = $this->notaRepository->findByChave($cabecalho['chave']);
        $atributos = [
            'chave' => $cabecalho['chave'],
            'emitente_cnpj' => $cabecalho['emitente_cnpj'],
            'emitente_nome' => mb_substr($cabecalho['emitente_nome'], 0, 255),
            'numero' => $cabecalho['numero'],
            'serie' => $cabecalho['serie'],
            'emitida_em' => $cabecalho['emitida_em'],
            'valor_total' => $cabecalho['valor_total'],
            'xml' => $xml,
        ];

        if ($nota === null) {
            try {
                $this->notaRepository->create([
                    ...$atributos,
                    'situacao' => NotaEntradaSituacao::Disponivel,
                    'origem' => 'upload',
                ]);
            } catch (UniqueConstraintViolationException) {
                // A sincronização com a SEFAZ gravou a mesma nota ao mesmo tempo.
                return 'duplicadas';
            }

            return 'importadas';
        }

        // A nota já veio da SEFAZ só como resumo: o XML enviado completa a nota.
        if ($nota->xml === null) {
            $this->notaRepository->update($nota, [
                ...$atributos,
                'situacao' => $nota->situacao === NotaEntradaSituacao::Resumo ? NotaEntradaSituacao::Disponivel : $nota->situacao,
            ]);

            return 'completadas';
        }

        return 'duplicadas';
    }
}
