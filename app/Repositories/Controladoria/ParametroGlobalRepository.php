<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\ParametroGlobal;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ParametroGlobalRepository
{
    public function exists(): bool
    {
        return ParametroGlobal::query()->exists();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return ParametroGlobal::query()
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function first(): ?ParametroGlobal
    {
        return ParametroGlobal::query()
            ->orderByDesc('created_at')
            ->first();
    }

    public function findByUuid(string $uuid): ?ParametroGlobal
    {
        return ParametroGlobal::query()->where('uuid', $uuid)->first();
    }

    public function create(array $data): ParametroGlobal
    {
        return DB::transaction(fn () => ParametroGlobal::query()->create($data));
    }

    public function updateByUuid(string $uuid, array $data): ?ParametroGlobal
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
}
