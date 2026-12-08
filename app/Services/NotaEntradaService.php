<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\NotaEntradaFiltrosData;
use App\Enums\NotaEntradaSituacao;
use App\Models\NotaEntrada;
use App\Repositories\Contracts\NotaEntradaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Notas de entrada (NF-e de compra): listagem e descarte das que não são de mercadoria.
 */
final class NotaEntradaService
{
    public function __construct(
        private readonly NotaEntradaRepositoryInterface $notaRepository,
    ) {}

    /**
     * @return LengthAwarePaginator<int, NotaEntrada>
     */
    public function listar(NotaEntradaFiltrosData $filtros): LengthAwarePaginator
    {
        return $this->notaRepository->paginate($filtros, NotaEntradaFiltrosData::POR_PAGINA);
    }

    /**
     * Marca como ignorada (ex.: conta de energia, material de uso próprio).
     *
     * @throws ValidationException se a nota já foi importada
     */
    public function ignorar(NotaEntrada $nota): NotaEntrada
    {
        if ($nota->situacao === NotaEntradaSituacao::Importada) {
            throw ValidationException::withMessages(['nota' => 'Esta nota já foi importada como compra.']);
        }

        return $this->notaRepository->update($nota, ['situacao' => NotaEntradaSituacao::Ignorada]);
    }

    /**
     * Volta uma nota ignorada para a fila: "a conferir" se já tem o XML, senão "aguardando XML".
     */
    public function restaurar(NotaEntrada $nota): NotaEntrada
    {
        if ($nota->situacao !== NotaEntradaSituacao::Ignorada) {
            return $nota;
        }

        return $this->notaRepository->update($nota, [
            'situacao' => $nota->xml !== null ? NotaEntradaSituacao::Disponivel : NotaEntradaSituacao::Resumo,
        ]);
    }
}
