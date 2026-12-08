<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\NotaEntradaFiltrosData;
use App\Enums\NotaEntradaSituacao;
use App\Models\NotaEntrada;
use App\Repositories\Contracts\NotaEntradaRepositoryInterface;
use App\Support\Documento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Implementação Eloquent. Sem regra de negócio aqui.
 */
final class NotaEntradaRepository implements NotaEntradaRepositoryInterface
{
    public function paginate(NotaEntradaFiltrosData $filtros, int $perPage): LengthAwarePaginator
    {
        return NotaEntrada::query()
            ->when($filtros->busca, fn (Builder $query, string $busca) => $this->applySearch($query, $busca))
            ->when($filtros->situacao, fn (Builder $query, NotaEntradaSituacao $situacao) => $query->where('situacao', $situacao))
            ->orderByDesc('emitida_em')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findByChave(string $chave): ?NotaEntrada
    {
        return NotaEntrada::query()->where('chave', $chave)->first();
    }

    public function create(array $attributes): NotaEntrada
    {
        return NotaEntrada::query()->create($attributes);
    }

    public function update(NotaEntrada $nota, array $attributes): NotaEntrada
    {
        $nota->update($attributes);

        return $nota;
    }

    public function resumosSemCiencia(int $limit): Collection
    {
        return NotaEntrada::query()
            ->where('situacao', NotaEntradaSituacao::Resumo)
            ->whereNull('ciencia_em')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function lockForUpdate(NotaEntrada $nota): NotaEntrada
    {
        return NotaEntrada::query()->lockForUpdate()->findOrFail($nota->id);
    }

    /**
     * @param  Builder<NotaEntrada>  $query
     */
    private function applySearch(Builder $query, string $busca): void
    {
        $digitos = Documento::clean($busca);

        $query->where(function (Builder $query) use ($busca, $digitos): void {
            $query->where('emitente_nome', 'like', "%{$busca}%");

            if ($digitos !== '') {
                $query->orWhere('emitente_cnpj', 'like', "%{$digitos}%")
                    ->orWhere('chave', 'like', "%{$digitos}%");

                if (ctype_digit($digitos) && strlen($digitos) <= 9) {
                    $query->orWhere('numero', (int) $digitos);
                }
            }
        });
    }
}
