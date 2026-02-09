<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Cliente;

class ClienteRepository
{
    public function findByPessoaUuid(string $pessoaUuid): ?Cliente
    {
        return Cliente::where('pessoa_uuid', $pessoaUuid)->first();
    }

    public function findByUuid(string $uuid): ?Cliente
    {
        return Cliente::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Cliente
    {
        return Cliente::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Cliente
    {
        return Cliente::query()->create($data);
    }

    public function update(Cliente $cliente, array $data): Cliente
    {
        $cliente->fill($data);
        $cliente->save();
        return $cliente->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Cliente
    {
        return Cliente::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Cliente $cliente): void
    {
        $cliente->delete();
    }

    public function deleteByPessoaUuid(string $pessoaUuid): bool
    {
        $clientes = Cliente::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $clientes->each->delete();

        return $clientes->isNotEmpty();
    }
}
