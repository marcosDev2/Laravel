<?php

namespace App\Repositories\Shared;

use App\Models\Shared\CampoPadrao;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CampoPadraoRepository
{
    private const JSON_COLUMNS = [
        'dados_json_controladoria',
        'dados_json_crm',
    ];

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return CampoPadrao::query()
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function first(): ?CampoPadrao
    {
        return CampoPadrao::query()->orderByDesc('created_at')->first();
    }

    public function findByUuid(string $uuid): ?CampoPadrao
    {
        return CampoPadrao::query()->where('uuid', $uuid)->first();
    }

    public function create(array $data): CampoPadrao
    {
        return DB::transaction(fn () => CampoPadrao::query()->create($this->normalizeJsonColumns($data)));
    }

    public function updateByUuid(string $uuid, array $data): ?CampoPadrao
    {
        $model = $this->findByUuid($uuid);

        if (!$model) {
            return null;
        }

        $model->fill($this->normalizeJsonColumns($data));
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

    private function normalizeJsonColumns(array $data): array
    {
        foreach (self::JSON_COLUMNS as $column) {
            if (!array_key_exists($column, $data) || !is_string($data[$column])) {
                continue;
            }

            $decoded = json_decode($data[$column], true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $data[$column] = $decoded;
            }
        }

        return $data;
    }
}
