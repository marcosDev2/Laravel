<?php

namespace App\Repositories\Crm;

use App\Models\Crm\Empresa;
use App\Models\User;
use App\Services\Auth\UserEmpresarialScopeService;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EmpresaRepository
{
    public function __construct(
        private readonly UserEmpresarialScopeService $scopeService,
    ) {}

    public function all(): Collection
    {
        return Empresa::query()
            ->with('pessoa.juridica')
            ->orderBy('created_at')
            ->get();
    }

    public function allForUser(User $user): Collection
    {
        return $this->scopedQueryForUser($user)
            ->orderBy('created_at')
            ->get();
    }

    public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
    {
        return Empresa::query()
            ->with('pessoa.juridica')
            ->when($q, fn ($query) => $query->whereHas(
                'pessoa',
                fn ($q2) => $q2->where('nome', 'ilike', "%{$q}%")
                    ->orWhere('cpf_cnpj', 'ilike', "%{$q}%")
            ))
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function paginateForUser(User $user, ?string $q, int $perPage = 15): LengthAwarePaginator
    {
        return $this->scopedQueryForUser($user)
            ->when($q, fn ($query) => $query->whereHas(
                'pessoa',
                fn ($q2) => $q2->where('nome', 'ilike', "%{$q}%")
                    ->orWhere('cpf_cnpj', 'ilike', "%{$q}%")
            ))
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function findByUuid(string $uuid): ?Empresa
    {
        return Empresa::query()
            ->with('pessoa.juridica')
            ->where('uuid', $uuid)
            ->first();
    }

    public function findByUuidOrFail(string $uuid): Empresa
    {
        return Empresa::query()
            ->with('pessoa.juridica')
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findByUuidOrFailForUser(User $user, string $uuid): Empresa
    {
        return $this->scopedQueryForUser($user)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findByIdentifierOrFail(string $identifier): Empresa
    {
        return Empresa::query()
            ->with('pessoa.juridica')
            ->where(function ($query) use ($identifier) {
                $query->where('uuid', $identifier)
                    ->orWhere('pessoa_uuid', $identifier);
            })
            ->firstOrFail();
    }

    public function findByIdentifierOrFailForUser(User $user, string $identifier): Empresa
    {
        return $this->scopedQueryForUser($user)
            ->where(function ($query) use ($identifier) {
                $query->where('uuid', $identifier)
                    ->orWhere('pessoa_uuid', $identifier);
            })
            ->firstOrFail();
    }

    public function getByUuids(array $uuids): Collection
    {
        return Empresa::query()
            ->with('pessoa.juridica')
            ->whereIn('uuid', $uuids)
            ->get();
    }

    public function getByPessoaUuids(array $pessoaUuids): Collection
    {
        return Empresa::query()
            ->with('pessoa.juridica')
            ->whereIn('pessoa_uuid', $pessoaUuids)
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
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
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

        return $empresa->refresh()->load('pessoa.juridica');
    }

    public function updateOrCreate(array $attributes, array $values): Empresa
    {
        return Empresa::query()->updateOrCreate($attributes, $values);
    }

    public function findByPessoaUuid(string $pessoaUuid): ?Empresa
    {
        return Empresa::query()
            ->with('pessoa.juridica')
            ->where('pessoa_uuid', $pessoaUuid)
            ->first();
    }

    public function getByPessoaUuid(string $pessoaUuid): Empresa
    {
        return $this->findByPessoaUuid($pessoaUuid)
            ?? throw new DomainException("Empresa não encontrada para uuid_pessoa: {$pessoaUuid}");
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
            ->with(['pessoaEmpresa', 'juridica'])
            ->whereHas('pessoaEmpresa')
            ->orderBy('nome')
            ->limit($limit)
            ->get();
    }

    public function listEmpresasForUser(User $user, int $limit = 5): \Illuminate\Support\Collection
    {
        $allowedPessoaUuids = $this->scopeService->allowedPessoaUuids($user);

        if ($allowedPessoaUuids === []) {
            return collect();
        }

        return \App\Models\Crm\Pessoa::query()
            ->with(['pessoaEmpresa', 'juridica'])
            ->whereIn('uuid', $allowedPessoaUuids)
            ->where('pf_pj', 'PJ')
            ->where('ativo', true)
            ->whereHas('pessoaEmpresa', fn ($query) => $query->where('ativo', true))
            ->orderBy('nome')
            ->limit($limit)
            ->get();
    }

    public function listEmpresasForGrupoEmpresarial(string $grupoUuid): \Illuminate\Support\Collection
    {
        return Empresa::query()
            ->with('pessoa.juridica')
            ->join('autorizacao.grupo_empresarial as ge', 'ge.pessoa_uuid', '=', 'crm.empresa.pessoa_uuid')
            ->where('ge.grupo_empresarial_uuid', $grupoUuid)
            ->where('crm.empresa.ativo', true)
            ->select('crm.empresa.*')
            ->distinct()
            ->orderBy('crm.empresa.created_at')
            ->get();
    }

    public function listEmpresasForGruposEmpresariais(array $grupoUuids): \Illuminate\Support\Collection
    {
        $grupoUuids = array_values(array_unique(array_filter($grupoUuids)));

        if ($grupoUuids === []) {
            return collect();
        }

        $grupos = \App\Models\Autorizacao\GrupoEmpresarialGrupo::query()
            ->whereIn('uuid', $grupoUuids)
            ->get(['uuid', 'nome'])
            ->keyBy('uuid');

        $empresasPorGrupo = Empresa::query()
            ->with('pessoa.juridica')
            ->join('autorizacao.grupo_empresarial as ge', 'ge.pessoa_uuid', '=', 'crm.empresa.pessoa_uuid')
            ->whereIn('ge.grupo_empresarial_uuid', $grupoUuids)
            ->where('crm.empresa.ativo', true)
            ->select('crm.empresa.*', 'ge.grupo_empresarial_uuid as grupo_uuid')
            ->distinct()
            ->orderBy('crm.empresa.created_at')
            ->get()
            ->groupBy('grupo_uuid');

        return collect($grupoUuids)->map(function (string $grupoUuid) use ($grupos, $empresasPorGrupo): array {
            $grupo = $grupos->get($grupoUuid);

            return [
                'grupo_uuid' => $grupoUuid,
                'grupo_nome' => $grupo?->nome,
                'empresas' => ($empresasPorGrupo->get($grupoUuid) ?? collect())
                    ->map(fn (Empresa $empresa) => [
                        'uuid' => $empresa->uuid,
                        'pessoa_uuid' => $empresa->pessoa_uuid,
                        'name' => $empresa->pessoa?->juridica?->nome_fantasia ?? $empresa->pessoa?->nome ?? $empresa->nome ?? null,
                        'nome_fantasia' => $empresa->pessoa?->juridica?->nome_fantasia,
                    ])
                    ->filter(fn (array $empresa) => ! empty($empresa['uuid']) && ! empty($empresa['name']))
                    ->values()
                    ->all(),
            ];
        });
    }

    public function listEmpresasForGruposEmpresariaisForUser(User $user, array $grupoUuids): \Illuminate\Support\Collection
    {
        $grupoUuids = array_values(array_unique(array_filter($grupoUuids)));

        if ($grupoUuids === []) {
            return collect();
        }

        $deniedPessoaUuids = $user->pessoasJuridicasNegadas()
            ->pluck('pessoa_uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->values()
            ->all();

        return $this->listEmpresasForGruposEmpresariais($grupoUuids)
            ->map(function (array $grupo) use ($deniedPessoaUuids): array {
                $grupo['empresas'] = collect($grupo['empresas'] ?? [])
                    ->reject(fn (array $empresa) => in_array((string) ($empresa['pessoa_uuid'] ?? ''), $deniedPessoaUuids, true))
                    ->map(function (array $empresa): array {
                        unset($empresa['pessoa_uuid']);

                        return $empresa;
                    })
                    ->values()
                    ->all();

                return $grupo;
            })
            ->values();
    }

    private function scopedQueryForUser(User $user)
    {
        $allowedPessoaUuids = $this->scopeService->allowedPessoaUuids($user);

        return Empresa::query()
            ->with('pessoa.juridica')
            ->where('ativo', true)
            ->when(
                $allowedPessoaUuids !== [],
                fn ($query) => $query->whereIn('pessoa_uuid', $allowedPessoaUuids),
                fn ($query) => $query->whereRaw('1 = 0')
            );
    }
}
