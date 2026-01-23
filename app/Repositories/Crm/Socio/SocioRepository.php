<?php

namespace App\Repositories\Crm\Socio;

use App\Models\Crm\Socio;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class SocioRepository
{
    public function paginate(?string $q = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = Socio::with('pessoa');

        if ($q) {
            $query->whereHas('pessoa', function ($query) use ($q) {
                $query->where('nome', 'ilike', "%{$q}%")
                      ->orWhere('cpf_cnpj', 'ilike', "%{$q}%");
            });
        }

        return $query->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): Socio
    {
        return Socio::with('pessoa')->where('uuid', $uuid)->firstOrFail();
    }

    public function findByPessoaId(int $pessoaId): ?Socio
    {
        return Socio::where('pessoa_id', $pessoaId)->first();
    }

    public function existsByPessoaId(int $pessoaId): bool
    {
        return Socio::where('pessoa_id', $pessoaId)->exists();
    }

    public function deleteByUuid(string $uuid): void
    {
        $socio = $this->findByUuidOrFail($uuid);

        // Verificar se o sócio tem vínculos ativos
        if ($socio->pessoa->sociosVinculos()->exists()) {
            throw new DomainException('Não é possível excluir um sócio que possui vínculos ativos com pessoas jurídicas.');
        }

        // Remover o flag socio da pessoa
        $socio->pessoa->update(['socio' => false]);

        // Excluir a especialização
        $socio->delete();
    }

    public function getAll(): EloquentCollection
    {
        return Socio::with('pessoa')->get();
    }

    public function getAtivos(): Collection
    {
        return Socio::with('pessoa')
            ->whereHas('pessoa', function ($query) {
                $query->where('ativo', true)
                      ->where('socio', true);
            })
            ->get()
            ->map(fn ($socio) => [
                'uuid' => $socio->uuid,
                'nome' => $socio->pessoa->nome,
            ]);
    }
}