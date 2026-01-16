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
        $historicoTable = (new Historico())->getTable();

        return Historico::query()
            ->with(['empresas', 'contaDebito', 'contaCredito'])
            ->whereExists(function ($q) use ($empresaId, $historicoTable) {
                $q->select(DB::raw(1))
                  ->from('controladoria.empresa_historico')
                  ->whereColumn('controladoria.empresa_historico.historico_id', "{$historicoTable}.id")
                  ->where('controladoria.empresa_historico.empresa_id', $empresaId)
                  ->where('controladoria.empresa_historico.ativo', true);
            })
            ->orderByDesc('created_at')
            ->get();
    }

    public function listByEmpresas(array $empresaIds): Collection
    {
        $historicoTable = (new Historico())->getTable();

        return Historico::query()
            ->with(['empresas', 'contaDebito', 'contaCredito'])
            ->whereExists(function ($q) use ($empresaIds, $historicoTable) {
                $q->select(DB::raw(1))
                  ->from('controladoria.empresa_historico')
                  ->whereColumn('controladoria.empresa_historico.historico_id', "{$historicoTable}.id")
                  ->whereIn('controladoria.empresa_historico.empresa_id', $empresaIds)
                  ->where('controladoria.empresa_historico.ativo', true);
            })
            ->orderByDesc('created_at')
            ->get();
    }

    public function listAll(): Collection
    {
        return Historico::query()
            ->with(['empresas', 'contaDebito', 'contaCredito'])
            ->orderByDesc('created_at')
            ->get();
    }

    public function paginate(?array $empresaIds = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = Historico::query()
            ->with(['empresas', 'contaDebito', 'contaCredito'])
            ->orderByDesc('created_at');

        if (!empty($empresaIds)) {
            $historicoTable = (new Historico())->getTable();
            $query->whereExists(function ($q) use ($empresaIds, $historicoTable) {
                $q->select(DB::raw(1))
                  ->from('controladoria.empresa_historico')
                  ->whereColumn('controladoria.empresa_historico.historico_id', "{$historicoTable}.id")
                  ->whereIn('controladoria.empresa_historico.empresa_id', $empresaIds)
                  ->where('controladoria.empresa_historico.ativo', true);
            });
        }

        return $query->paginate($perPage);
    }

    public function existsDuplicate(?int $empresaId, ?string $descricao, ?int $contaDebitoId, ?int $contaCreditoId): bool
    {
        $query = Historico::query()->where('descricao', $descricao);

        if (is_null($empresaId)) {
            $query->whereDoesntHave('empresas');
        } else {
            $historicoTable = (new Historico())->getTable();
            $query->whereExists(function ($q) use ($empresaId, $historicoTable) {
                $q->select(DB::raw(1))
                  ->from('controladoria.empresa_historico')
                  ->whereColumn('controladoria.empresa_historico.historico_id', "{$historicoTable}.id")
                  ->where('controladoria.empresa_historico.empresa_id', $empresaId)
                  ->where('controladoria.empresa_historico.ativo', true);
            });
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
        $model = $this->findByUuid($uuid);
        if ($model) {
            // detach empresas first to ensure pivot cleanup
            $model->empresas()->detach();
            $model->delete();
        }
    }

    public function updateByUuid(string $uuid, array $data): ?Historico
    {
        $historico = $this->findByUuid($uuid);
        if (!$historico) {
            return null;
        }
        $historico->fill($data);
        $historico->save();
        return $historico;
    }

    public function attachEmpresas(Historico $historico, array $empresaIds): void
    {
        if (empty($empresaIds)) {
            return;
        }
        $pairs = [];
        foreach ($empresaIds as $id) {
            $pairs[$id] = ['ativo' => true];
        }
        $historico->empresas()->syncWithoutDetaching($pairs);
    }

    public function syncEmpresas(Historico $historico, array $empresaIds): void
    {
        $historico->empresas()->sync($empresaIds);
    }

    /**
     * Set pivot `ativo` per empresa according to provided list.
     * - empresas in $empresaIds: attach if missing and set ativo=true
     * - empresas attached but not in $empresaIds: set ativo=false
     */
    public function syncEmpresasAtivo(Historico $historico, array $empresaIds): void
    {
        $historico->loadMissing('empresas');
        $attached = $historico->empresas->pluck('id')->all();

        // activate or attach provided ids
        foreach ($empresaIds as $id) {
            if (in_array($id, $attached, true)) {
                $historico->empresas()->updateExistingPivot($id, ['ativo' => true]);
            } else {
                $historico->empresas()->attach($id, ['ativo' => true]);
            }
        }

        // deactivate attachments not in provided list
        $toDeactivate = array_diff($attached, $empresaIds);
        foreach ($toDeactivate as $id) {
            $historico->empresas()->updateExistingPivot($id, ['ativo' => false]);
        }
    }

    public function detachAllEmpresas(Historico $historico): void
    {
        $historico->empresas()->detach();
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
