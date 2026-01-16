<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\Historico;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class HistoricoRepository
{
    public function create(array $data): Historico
    {
        return DB::transaction(function () use ($data) {
            return Historico::create($data);
        });
    }

    public function findById(int $id): ?Historico
    {
        return Historico::query()->find($id);
    }

    public function findByUuid(string $uuid): ?Historico
    {
        return Historico::query()->where('uuid', $uuid)->first();
    }

    public function listByEmpresa(int $empresaId): Collection
    {
        return Historico::query()
            ->with(['empresa', 'contaDebito', 'contaCredito'])
            ->where('empresa_id', $empresaId)
            ->orderByDesc('created_at')
            ->get();
    }

    public function listByEmpresas(array $empresaIds): Collection
    {
        return Historico::query()
            ->with(['empresa', 'contaDebito', 'contaCredito'])
            ->whereIn('empresa_id', $empresaIds)
            ->orderByDesc('created_at')
            ->get();
    }

    public function listAll(): Collection
    {
        return Historico::query()
            ->with(['empresa', 'contaDebito', 'contaCredito'])
            ->orderByDesc('created_at')
            ->get();
    }

    public function paginate(?array $empresaIds = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = Historico::query()
            ->with(['empresa', 'contaDebito', 'contaCredito'])
            ->orderByDesc('created_at');

        if (!empty($empresaIds)) {
            $query->whereIn('empresa_id', $empresaIds);
        }

        return $query->paginate($perPage);
    }

    public function existsDuplicate(?int $empresaId, ?string $descricao, ?int $contaDebitoId, ?int $contaCreditoId): bool
    {
        $query = Historico::query()
            ->where('descricao', $descricao);

        if (is_null($empresaId)) {
            $query->whereNull('empresa_id');
        } else {
            $query->where('empresa_id', $empresaId);
        }

        if (is_null($contaDebitoId)) {
            $query->whereNull('conta_debito_id');
        } else {
            $query->where('conta_debito_id', $contaDebitoId);
        }

        if (is_null($contaCreditoId)) {
            $query->whereNull('conta_credito_id');
        } else {
            $query->where('conta_credito_id', $contaCreditoId);
        }

        return $query->exists();
    }

    public function deleteByUuid(string $uuid): void
    {
        Historico::query()->where('uuid', $uuid)->delete();
    }

    public function updateByUuid(string $uuid, array $data): ?Historico
    {
        $historico = $this->findByUuid($uuid);
        if ($historico) {
            $historico->update($data);
        }
        return $historico;
    }

    /**
     * Verifica se existe algum histórico que referencia a conta (como débito ou crédito).
     */
    public function existsByContaId(int $planoId): bool
    {
        return Historico::query()
            ->where('conta_debito_id', $planoId)
            ->orWhere('conta_credito_id', $planoId)
            ->exists();
    }
}
