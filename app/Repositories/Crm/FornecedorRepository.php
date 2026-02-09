<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Fornecedor;

class FornecedorRepository
{
    public function findByPessoaUuid(string $pessoaUuid): ?Fornecedor
    {
        return Fornecedor::where('pessoa_uuid', $pessoaUuid)->first();
    }

    public function findByUuid(string $uuid): ?Fornecedor
    {
        return Fornecedor::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Fornecedor
    {
        return Fornecedor::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Fornecedor
    {
        return Fornecedor::query()->create($data);
    }

    public function update(Fornecedor $fornecedor, array $data): Fornecedor
    {
        $fornecedor->fill($data);
        $fornecedor->save();
        return $fornecedor->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Fornecedor
    {
        return Fornecedor::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Fornecedor $fornecedor): void
    {
        $fornecedor->delete();
    }

    public function deleteByPessoaUuid(string $pessoaUuid): bool
    {
        $fornecedores = Fornecedor::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $fornecedores->each->delete();

        return $fornecedores->isNotEmpty();
    }
}
