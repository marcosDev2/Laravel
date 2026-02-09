<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Telefone;
use Illuminate\Support\Collection;

class TelefoneRepository
{
    public function findByPessoaUuid(string $pessoaUuid): Collection
    {
        return Telefone::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->orderBy('tipo')
            ->get();
    }

    public function findByUuid(string $uuid): ?Telefone
    {
        return Telefone::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Telefone
    {
        return Telefone::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Telefone
    {
        return Telefone::query()->create($data);
    }

    public function update(Telefone $telefone, array $data): Telefone
    {
        $telefone->fill($data);
        $telefone->save();
        return $telefone->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Telefone
    {
        return Telefone::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Telefone $telefone): void
    {
        $telefone->delete();
    }

    public function deleteByUuid(string $uuid): bool
    {
        $telefone = $this->findByUuid($uuid);

        if (!$telefone) {
            return false;
        }

        $telefone->delete();

        return true;
    }

    public function deleteByPessoaUuid(string $pessoaUuid): int
    {
        $telefones = Telefone::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $telefones->each->delete();

        return $telefones->count();
    }
}
