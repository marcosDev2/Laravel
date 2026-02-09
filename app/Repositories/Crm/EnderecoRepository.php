<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Endereco;
use Illuminate\Support\Collection;

class EnderecoRepository
{
    public function findByPessoaUuid(string $pessoaUuid): Collection
    {
        return Endereco::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->orderBy('principal', 'desc')
            ->orderBy('tipo')
            ->get();
    }

    public function findByUuid(string $uuid): ?Endereco
    {
        return Endereco::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Endereco
    {
        return Endereco::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Endereco
    {
        return Endereco::query()->create($data);
    }

    public function update(Endereco $endereco, array $data): Endereco
    {
        $endereco->fill($data);
        $endereco->save();
        return $endereco->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Endereco
    {
        return Endereco::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Endereco $endereco): void
    {
        $endereco->delete();
    }

    public function deleteByUuid(string $uuid): bool
    {
        $endereco = $this->findByUuid($uuid);

        if (!$endereco) {
            return false;
        }

        $endereco->delete();

        return true;
    }

    public function deleteByPessoaUuid(string $pessoaUuid): int
    {
        $enderecos = Endereco::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $enderecos->each->delete();

        return $enderecos->count();
    }
}
