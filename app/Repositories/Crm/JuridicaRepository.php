<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Juridica;

class JuridicaRepository
{
    public function findByPessoaUuid(string $pessoaUuid): ?Juridica
    {
        return Juridica::where('pessoa_uuid', $pessoaUuid)->first();
    }

    public function findByUuid(string $uuid): ?Juridica
    {
        return Juridica::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Juridica
    {
        return Juridica::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Juridica
    {
        return Juridica::query()->create($data);
    }

    public function update(Juridica $juridica, array $data): Juridica
    {
        $juridica->fill($data);
        $juridica->save();
        return $juridica->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Juridica
    {
        return Juridica::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Juridica $juridica): void
    {
        $juridica->delete();
    }

    public function deleteByPessoaUuid(string $pessoaUuid): bool
    {
        $juridicas = Juridica::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $juridicas->each->delete();

        return $juridicas->isNotEmpty();
    }
}
