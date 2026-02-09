<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Contato;
use Illuminate\Support\Collection;

class ContatoRepository
{
    public function findByPessoaUuid(string $pessoaUuid): Collection
    {
        return Contato::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->orderBy('nome')
            ->get();
    }

    public function findByUuid(string $uuid): ?Contato
    {
        return Contato::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Contato
    {
        return Contato::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Contato
    {
        return Contato::query()->create($data);
    }

    public function update(Contato $contato, array $data): Contato
    {
        $contato->fill($data);
        $contato->save();
        return $contato->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Contato
    {
        return Contato::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Contato $contato): void
    {
        $contato->delete();
    }

    public function deleteByUuid(string $uuid): bool
    {
        $contato = $this->findByUuid($uuid);

        if (!$contato) {
            return false;
        }

        $contato->delete();

        return true;
    }

    public function deleteByPessoaUuid(string $pessoaUuid): int
    {
        $contatos = Contato::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $contatos->each->delete();

        return $contatos->count();
    }
}
