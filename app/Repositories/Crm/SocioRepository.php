<?php

namespace App\Repositories\Crm;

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

    public function findByPessoaUuid(string $pessoaUuid): ?Socio
    {
        return Socio::with('pessoa')->where('pessoa_uuid', $pessoaUuid)->first();
    }

    public function existsByPessoaUuid(string $pessoaUuid): bool
    {
        return Socio::where('pessoa_uuid', $pessoaUuid)->exists();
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

    public function create(array $data): Socio
    {
        return Socio::query()->create($data);
    }

    public function updateOrCreate(array $attributes, array $values): Socio
    {
        return Socio::query()->updateOrCreate($attributes, $values);
    }

    public function deleteByPessoaUuid(string $pessoaUuid): bool
    {
        $socios = Socio::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->get();

        $socios->each->delete();

        return $socios->isNotEmpty();
    }
}
