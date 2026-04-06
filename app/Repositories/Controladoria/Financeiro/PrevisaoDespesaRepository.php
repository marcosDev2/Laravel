<?php

namespace App\Repositories\Controladoria\Financeiro;

use App\Enums\PrevisaoDespesaCompetenciaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesa;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesaCompetencia;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PrevisaoDespesaRepository
{
    public function paginate(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        return PrevisaoDespesa::query()
            ->with([
                'pessoa:uuid,nome',
            ])
            ->withCount([
                'competencias as competencias_pendentes' => fn($query) => $query->where(
                    'status',
                    PrevisaoDespesaCompetenciaStatus::PENDENTE->value
                ),
                'competencias as competencias_efetivadas' => fn($query) => $query->where(
                    'status',
                    PrevisaoDespesaCompetenciaStatus::EFETIVADA->value
                ),
            ])
            ->when(
                !empty($params['status']),
                fn($query) => $query->where('status', $params['status'])
            )
            ->when(
                !empty($params['pessoa_uuid']),
                fn($query) => $query->where('pessoa_uuid', $params['pessoa_uuid'])
            )
            ->when(
                !empty($params['empresa_uuid']),
                fn($query) => $query->where('empresa_uuid', $params['empresa_uuid'])
            )
            ->latest('created_at')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid, array $relations = []): PrevisaoDespesa
    {
        return PrevisaoDespesa::query()
            ->with($relations)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findByUuidForUpdateOrFail(string $uuid, array $relations = []): PrevisaoDespesa
    {
        return PrevisaoDespesa::query()
            ->with($relations)
            ->where('uuid', $uuid)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function findCompetenciaByUuidForUpdateOrFail(
        string $competenciaUuid,
        array $relations = []
    ): PrevisaoDespesaCompetencia {
        return PrevisaoDespesaCompetencia::query()
            ->with($relations)
            ->where('uuid', $competenciaUuid)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function create(array $attributes): PrevisaoDespesa
    {
        return PrevisaoDespesa::query()->create($attributes);
    }

    public function update(PrevisaoDespesa $previsao, array $attributes): PrevisaoDespesa
    {
        $previsao->update($attributes);

        return $previsao;
    }

    public function delete(PrevisaoDespesa $previsao): void
    {
        $previsao->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $competencias
     */
    public function replaceCompetencias(PrevisaoDespesa $previsao, array $competencias): void
    {
        $previsao->competencias()->delete();
        $this->createCompetencias($previsao, $competencias);
    }

    /**
     * @return Collection<int, PrevisaoDespesaCompetencia>
     */
    public function findCompetenciasByPrevisaoUuidForUpdate(string $previsaoUuid): Collection
    {
        return PrevisaoDespesaCompetencia::query()
            ->where('previsao_despesa_uuid', $previsaoUuid)
            ->lockForUpdate()
            ->get();
    }

    /**
     * @param  array<int, array<string, mixed>>  $competencias
     */
    public function createCompetencias(PrevisaoDespesa $previsao, array $competencias): void
    {
        if ($competencias === []) {
            return;
        }

        $previsao->competencias()->createMany($competencias);
    }

    public function deleteCompetencia(PrevisaoDespesaCompetencia $competencia): void
    {
        $competencia->delete();
    }

    public function hasCompetenciaEfetivada(string $previsaoUuid): bool
    {
        return PrevisaoDespesaCompetencia::query()
            ->where('previsao_despesa_uuid', $previsaoUuid)
            ->where('status', PrevisaoDespesaCompetenciaStatus::EFETIVADA->value)
            ->exists();
    }

    public function countCompetenciasPendentes(string $previsaoUuid): int
    {
        return PrevisaoDespesaCompetencia::query()
            ->where('previsao_despesa_uuid', $previsaoUuid)
            ->where('status', PrevisaoDespesaCompetenciaStatus::PENDENTE->value)
            ->count();
    }

    public function updateCompetencia(
        PrevisaoDespesaCompetencia $competencia,
        array $attributes
    ): PrevisaoDespesaCompetencia {
        $competencia->update($attributes);

        return $competencia;
    }
}
