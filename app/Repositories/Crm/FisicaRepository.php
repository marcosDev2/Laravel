<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Fisica;

class FisicaRepository
{
    public function findByPessoaUuid(string $pessoaUuid): ?Fisica
    {
        return Fisica::where('pessoa_uuid', $pessoaUuid)->first();
    }

    public function findByUuid(string $uuid): ?Fisica
    {
        return Fisica::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Fisica
    {
        return Fisica::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Fisica
    {
        return Fisica::query()->create($data);
    }

    public function update(Fisica $fisica, array $data): Fisica
    {
        $fisica->fill($data);
        $fisica->save();
        return $fisica->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Fisica
    {
        return Fisica::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Fisica $fisica): void
    {
        $fisica->delete();
    }

    public function deleteByPessoaUuid(string $pessoaUuid): bool
    {
        $registros = Fisica::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $registros->each->delete();

        return $registros->isNotEmpty();
    }
}
