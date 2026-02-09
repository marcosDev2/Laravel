<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Motorista;

class MotoristaRepository
{
    public function findByPessoaUuid(string $pessoaUuid): ?Motorista
    {
        return Motorista::where('pessoa_uuid', $pessoaUuid)->first();
    }

    public function findByUuid(string $uuid): ?Motorista
    {
        return Motorista::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Motorista
    {
        return Motorista::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Motorista
    {
        return Motorista::query()->create($data);
    }

    public function update(Motorista $motorista, array $data): Motorista
    {
        $motorista->fill($data);
        $motorista->save();
        return $motorista->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Motorista
    {
        return Motorista::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Motorista $motorista): void
    {
        $motorista->delete();
    }

    public function deleteByPessoaUuid(string $pessoaUuid): bool
    {
        $motoristas = Motorista::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $motoristas->each->delete();

        return $motoristas->isNotEmpty();
    }
}
