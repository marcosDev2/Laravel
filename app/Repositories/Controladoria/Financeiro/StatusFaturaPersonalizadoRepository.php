<?php

namespace App\Repositories\Controladoria\Financeiro;

use App\Models\Controladoria\Financeiro\StatusFaturaPersonalizado;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class StatusFaturaPersonalizadoRepository
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        return StatusFaturaPersonalizado::query()
            ->orderBy('descricao')
            ->paginate($perPage);
    }

    public function all(): Collection
    {
        return StatusFaturaPersonalizado::query()
            ->orderBy('descricao')
            ->get();
    }

    public function findByUuidOrFail(string $uuid): StatusFaturaPersonalizado
    {
        return StatusFaturaPersonalizado::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): StatusFaturaPersonalizado
    {
        return StatusFaturaPersonalizado::create($data);
    }

    public function update(StatusFaturaPersonalizado $status, array $data): StatusFaturaPersonalizado
    {
        $status->update($data);

        return $status;
    }

    public function delete(StatusFaturaPersonalizado $status): void
    {
        $status->delete();
    }
}
