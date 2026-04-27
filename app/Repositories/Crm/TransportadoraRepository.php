<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Transportadora;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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
            ->with('pessoa.juridica')
            ->first();
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Transportadora::query()
            ->select('crm.transportadora.*')
            ->join('crm.pessoa as p', 'p.uuid', '=', 'crm.transportadora.pessoa_uuid')
            ->with('pessoa.juridica')
            ->when(!empty($filters['q']), function ($query) use ($filters) {
                $q = $filters['q'];

                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('p.nome', 'ilike', "%{$q}%")
                        ->orWhere('p.cpf_cnpj', 'ilike', "%{$q}%");
                });
            })
            ->when(array_key_exists('internacional', $filters), fn ($query) => $query->where('p.internacional', (bool) $filters['internacional']))
            ->when(array_key_exists('ativo', $filters), fn ($query) => $query->where('p.ativo', (bool) $filters['ativo']))
            ->orderBy('p.nome')
            ->paginate($perPage);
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
