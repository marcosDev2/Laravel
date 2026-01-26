<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\CentroDeCusto;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CentroDeCustoRepository
{
    public function create(array $data): CentroDeCusto
    {
        return DB::transaction(function () use ($data) {
            return CentroDeCusto::create($data);
        });
    }

    public function findByUuid(string $uuid): ?CentroDeCusto
    {
        return CentroDeCusto::query()->where('uuid', $uuid)->first();
    }

    public function listAll(): Collection
    {
        return CentroDeCusto::query()->orderByDesc('created_at')->get();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return CentroDeCusto::query()
            ->with(['empresaCentroDeCustos.empresa.pessoa'])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function updateByUuid(string $uuid, array $data): ?CentroDeCusto
    {
        $model = $this->findByUuid($uuid);
        if ($model) {
            $model->update($data);
        }
        return $model;
    }

    public function deleteByUuid(string $uuid): void
    {
        $model = $this->findByUuid($uuid);
        if ($model) {
            $model->delete();
        }
    }
}
