<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Transportadora;

class TransportadoraRepository
{
    public function findByPessoaUuid(string $pessoaUuid): ?Transportadora
    {
        return Transportadora::where('pessoa_uuid', $pessoaUuid)->first();
    }

    public function findByCpfCnpj(string $cpfCnpj): ?Transportadora
    {
        return Transportadora::query()
            ->whereHas('pessoa', fn ($query) => $query->where('cpf_cnpj', $cpfCnpj))
            ->with('pessoa')
            ->first();
    }

    public function findByUuid(string $uuid): ?Transportadora
    {
        return Transportadora::where('uuid', $uuid)->first();
    }

    public function findByUuidOrFail(string $uuid): Transportadora
    {
        return Transportadora::where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): Transportadora
    {
        return Transportadora::query()->create($data);
    }

    public function update(Transportadora $transportadora, array $data): Transportadora
    {
        $transportadora->fill($data);
        $transportadora->save();

        return $transportadora->refresh();
    }

    public function updateOrCreate(array $attributes, array $values): Transportadora
    {
        return Transportadora::query()->updateOrCreate($attributes, $values);
    }

    public function delete(Transportadora $transportadora): void
    {
        $transportadora->delete();
    }

    public function deleteByPessoaUuid(string $pessoaUuid): bool
    {
        $transportadoras = Transportadora::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $transportadoras->each->delete();

        return $transportadoras->isNotEmpty();
    }
}
