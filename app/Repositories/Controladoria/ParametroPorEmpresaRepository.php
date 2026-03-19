<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\ParametroPorEmpresa;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ParametroPorEmpresaRepository
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return ParametroPorEmpresa::query()
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findByUuid(string $uuid): ?ParametroPorEmpresa
    {
        return ParametroPorEmpresa::query()
            ->where('uuid', $uuid)
            ->first();
    }

    /**
     * @param  array<int, string>  $empresaUuids
     * @return array<string, array{taxa_juros: float|null, taxa_multa: float|null}>
     */
    public function getTaxasByEmpresaUuids(array $empresaUuids): array
    {
        $empresaUuids = array_values(array_unique(array_filter(
            $empresaUuids,
            static fn ($uuid) => is_string($uuid) && trim($uuid) !== ''
        )));

        if ($empresaUuids === []) {
            return [];
        }

        $rows = ParametroPorEmpresa::query()
            ->select(['empresa_uuid', 'taxa_juros', 'taxa_multa'])
            ->whereIn('empresa_uuid', $empresaUuids)
            ->get();

        $result = [];

        foreach ($rows as $row) {
            if (!is_string($row->empresa_uuid) || trim($row->empresa_uuid) === '') {
                continue;
            }

            $result[$row->empresa_uuid] = [
                'taxa_juros' => $row->taxa_juros !== null ? (float) $row->taxa_juros : null,
                'taxa_multa' => $row->taxa_multa !== null ? (float) $row->taxa_multa : null,
            ];
        }

        return $result;
    }

    public function create(array $data): ParametroPorEmpresa
    {
        return DB::transaction(fn () => ParametroPorEmpresa::query()->create($data));
    }

    public function updateByUuid(string $uuid, array $data): ?ParametroPorEmpresa
    {
        $model = $this->findByUuid($uuid);

        if (!$model) {
            return null;
        }

        $model->fill($data);
        $model->save();

        return $model->fresh();
    }

    public function deleteByUuid(string $uuid): void
    {
        $model = $this->findByUuid($uuid);

        if ($model) {
            $model->delete();
        }
    }

    public function existsByContaFluxoUuid(string $contaFluxoUuid): bool
    {
        return ParametroPorEmpresa::query()
            ->where('conta_fluxo_uuid', $contaFluxoUuid)
            ->exists();
    }
}
