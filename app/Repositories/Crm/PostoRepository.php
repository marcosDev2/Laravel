<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Posto;

class PostoRepository
{
    public function findByPessoaUuid(string $pessoaUuid): ?Posto
    {
        return Posto::where('pessoa_uuid', $pessoaUuid)->first();
    }

    public function findByUuid(string $uuid): ?Posto
    {
        return Posto::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Posto
    {
        return Posto::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Posto
    {
        return Posto::query()->create($data);
    }

    public function update(Posto $posto, array $data): Posto
    {
        $posto->fill($data);
        $posto->save();
        return $posto->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Posto
    {
        return Posto::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Posto $posto): void
    {
        $posto->delete();
    }

    public function deleteByPessoaUuid(string $pessoaUuid): bool
    {
        $postos = Posto::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $postos->each->delete();

        return $postos->isNotEmpty();
    }
}
