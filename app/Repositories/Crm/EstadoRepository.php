<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Estado;
use Illuminate\Database\Eloquent\Collection;

class EstadoRepository
{
    public function all(): Collection
    {
        return Estado::all();
    }

    public function findById(int $id): ?Estado
    {
        return Estado::find($id);
    }

    public function findByUuid(string $uuid): ?Estado
    {
        return Estado::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Estado
    {
        return Estado::where('uuid', $uuid)->firstOrFail();
    }

    public function findByUf(string $uf): ?Estado
    {
        return Estado::where('uf', $uf)->first();
    }

    public function create(array $data): Estado
    {
        return Estado::query()->create($data);
    }

    public function update(Estado $estado, array $data): Estado
    {
        $estado->fill($data);
        $estado->save();
        return $estado->refresh();
    }

    public function delete(Estado $estado): void
    {
        $estado->delete();
    }
}
