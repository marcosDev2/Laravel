<?php

namespace App\Repositories\Controladoria\Financeiro;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnexo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFaturaAnotacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class FinanceiroFaturaRepository
{
    private const LIST_RELATIONS = [
        'empresa.pessoa',
        'pessoa',
        'historico',
    ];

    public function paginate(array $params = [], array $relations = self::LIST_RELATIONS): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        return FinanceiroFatura::query()
            ->with($relations)
            ->latest('created_at')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid, array $relations = []): FinanceiroFatura
    {
        return $this->withRelations($relations)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findByDocumentoOrFail(string $documento, array $relations = []): FinanceiroFatura
    {
        $documento = trim($documento);

        return $this->withRelations($relations)
            ->where(function (Builder $query) use ($documento) {
                $query->where('documento', $documento);

                if ($documento !== '' && is_numeric($documento)) {
                    $query->orWhere('id', (int) $documento);
                }
            })
            ->firstOrFail();
    }

    public function findByIdOrUuidOrFail(int|string $identifier, array $relations = []): FinanceiroFatura
    {
        $query = $this->withRelations($relations);

        if (is_numeric($identifier)) {
            $query->where('id', (int) $identifier);
        } else {
            $query->where('uuid', (string) $identifier);
        }

        return $query->firstOrFail();
    }

    public function create(array $attributes): FinanceiroFatura
    {
        return FinanceiroFatura::create($attributes);
    }

    public function update(FinanceiroFatura $fatura, array $attributes): FinanceiroFatura
    {
        $fatura->update($attributes);

        return $fatura;
    }

    public function delete(FinanceiroFatura $fatura): void
    {
        $fatura->delete();
    }

    public function createAnexo(FinanceiroFatura $fatura, array $attributes): FinanceiroFaturaAnexo
    {
        $payload = array_merge([
            'fatura_id' => $fatura->id,
            'documento' => $fatura->documento ?: (string) $fatura->id,
        ], $attributes);

        return $fatura->anexos()->create($payload);
    }

    public function createAnotacao(FinanceiroFatura $fatura, array $attributes): FinanceiroFaturaAnotacao
    {
        $payload = array_merge([
            'fatura_id' => $fatura->id,
            'documento' => $fatura->documento ?: (string) $fatura->id,
        ], $attributes);

        return $fatura->anotacoes()->create($payload);
    }

    public function findAnexoForFatura(FinanceiroFatura $fatura, int $anexoId): FinanceiroFaturaAnexo
    {
        return FinanceiroFaturaAnexo::query()
            ->where('id', $anexoId)
            ->where(function (Builder $query) use ($fatura) {
                $query->where('documento', $fatura->documento)
                    ->orWhere('fatura_id', $fatura->id);
            })
            ->firstOrFail();
    }

    public function deleteAnexo(FinanceiroFaturaAnexo $anexo): void
    {
        $anexo->delete();
    }

    private function withRelations(array $relations): Builder
    {
        if ($relations === []) {
            return FinanceiroFatura::query();
        }

        return FinanceiroFatura::query()->with($relations);
    }
}
