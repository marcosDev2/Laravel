<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Empresa;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EmpresaRepository
{
    public function all(): Collection
    {
        return Empresa::query()
            ->with('pessoa')
            ->orderBy('created_at')
            ->get();
    }
    
    public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
    {
        return Empresa::query()
            ->with('pessoa')
            ->when($q, fn($query) => $query->whereHas(
                'pessoa',
                fn($q2) =>
                $q2->where('nome', 'ilike', "%{$q}%")
                    ->orWhere('cpf_cnpj', 'ilike', "%{$q}%")
            ))
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function findByUuid(string $uuid): ?Empresa
    {
        return Empresa::query()
            ->with('pessoa')
            ->where('uuid', $uuid)
            ->first();
    }

    public function findByUuidOrFail(string $uuid): Empresa
    {
        return Empresa::query()
            ->with('pessoa')
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function getByUuids(array $uuids): Collection
    {
        return Empresa::query()
            ->with('pessoa')
            ->whereIn('uuid', $uuids)
            ->get();
    }

    public function getByUuid(string $uuid): Empresa
    {
        return $this->findByUuid($uuid)
            ?? throw new DomainException("Empresa não encontrada: {$uuid}");
    }

    public function getIdByUuid(string $uuid): int
    {
        return $this->getByUuid($uuid)->id;
    }

    public function existsByPessoaUuid(string $pessoaUuid, ?int $ignoreId = null): bool
    {
        return Empresa::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function create(array $data): Empresa
    {
        return Empresa::query()->create($data);
    }

    public function update(Empresa $empresa, array $data): Empresa
    {
        $empresa->fill($data);
        $empresa->save();
        return $empresa->refresh()->load('pessoa');
    }

    public function updateOrCreate(array $attributes, array $values): Empresa
    {
        return Empresa::query()->updateOrCreate($attributes, $values);
    }

    public function findByPessoaUuid(string $pessoaUuid): ?Empresa
    {
        return Empresa::where('pessoa_uuid', $pessoaUuid)->first();
    }

    public function delete(Empresa $empresa): void
    {
        $empresa->delete();
    }

    public function deleteByPessoaUuid(string $pessoaUuid): bool
    {
        $empresas = Empresa::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $empresas->each->delete();

        return $empresas->isNotEmpty();
    }

    /**
     * Lista pessoas que têm empresa associada.
     * Usado para listagem rápida de empresas.
     */
    public function listEmpresas(int $limit = 5): \Illuminate\Support\Collection
    {
        return \App\Models\Crm\Pessoa::query()
            ->with('pessoaEmpresa')
            ->whereHas('pessoaEmpresa')
            ->orderBy('nome')
            ->limit($limit)
            ->get();
    }
}
