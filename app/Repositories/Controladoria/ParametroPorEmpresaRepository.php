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
