<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\EmpresaPlanoDeContas;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class EmpresaPlanoDeContasRepository
{
    public function existsByPessoaUuidAndIndice(string $uuidPessoa, string $indice): bool
    {
        return EmpresaPlanoDeContas::query()
            ->where('uuid_pessoa', $uuidPessoa)
            ->whereHas('planoDeContas', fn($q) => $q->where('indice', $indice))
            ->exists();
    }

    public function existsByEmpresaAndIndice(string $empresaUuid, string $indice): bool
    {
        return EmpresaPlanoDeContas::query()
            ->where('empresa_uuid', $empresaUuid)
            ->whereHas('planoDeContas', fn($q) => $q->where('indice', $indice))
            ->exists();
    }

    public function firstOrCreate(array $where, array $payload = []): EmpresaPlanoDeContas
    {
        return EmpresaPlanoDeContas::query()->firstOrCreate($where, $payload);
    }

    public function getByPlanoUuid(string $planoUuid, bool $withTrashed = false): Collection
    {
        $query = EmpresaPlanoDeContas::query();

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query
            ->where('plano_de_contas_uuid', $planoUuid)
            ->get();
    }

    public function syncByPlanoUuid(string $planoUuid, array $empresaMap): array
    {
        $existing = $this->getByPlanoUuid($planoUuid, true);
        $existingEmpresaUuids = array_values(array_unique($existing->pluck('empresa_uuid')->filter()->all()));
        $empresaUuids = array_keys($empresaMap);

        $removedUuids = [];

        foreach ($existing as $v) {
            if (!in_array($v->empresa_uuid, $empresaUuids, true)) {
                if (!$v->trashed()) {
                    $removedUuids[] = $v->uuid;
                    $v->delete();
                }
                continue;
            }

            if ($v->trashed()) {
                $v->restore();
            }

            if (!$v->ativo) {
                $v->ativo = true;
            }

            $uuidPessoa = $empresaMap[$v->empresa_uuid] ?? null;
            if ($uuidPessoa !== null && $v->uuid_pessoa !== $uuidPessoa) {
                $v->uuid_pessoa = $uuidPessoa;
            }

            if ($v->isDirty()) {
                $v->save();
            }
        }

        $toCreate = array_diff($empresaUuids, $existingEmpresaUuids);
        foreach ($toCreate as $empresaUuid) {
            EmpresaPlanoDeContas::create([
                'uuid' => (string) Str::uuid(),
                'empresa_uuid' => $empresaUuid,
                'uuid_pessoa' => $empresaMap[$empresaUuid] ?? null,
                'plano_de_contas_uuid' => $planoUuid,
                'ativo' => true,
            ]);
        }

        return $removedUuids;
    }

    public function firstOrCreateByEmpresaAndPlano(
        string $empresaUuid,
        string $planoUuid,
        ?string $uuidPessoa = null
    ): EmpresaPlanoDeContas
    {
        $vinculo = EmpresaPlanoDeContas::withTrashed()
            ->where('empresa_uuid', $empresaUuid)
            ->where('plano_de_contas_uuid', $planoUuid)
            ->first();

        if (!$vinculo) {
            return EmpresaPlanoDeContas::create([
                'uuid' => (string) Str::uuid(),
                'empresa_uuid' => $empresaUuid,
                'uuid_pessoa' => $uuidPessoa,
                'plano_de_contas_uuid' => $planoUuid,
                'ativo' => true,
            ]);
        }

        if ($vinculo->trashed()) {
            $vinculo->restore();
        }

        if (!$vinculo->ativo) {
            $vinculo->ativo = true;
        }

        if ($uuidPessoa !== null && $vinculo->uuid_pessoa !== $uuidPessoa) {
            $vinculo->uuid_pessoa = $uuidPessoa;
        }

        if ($vinculo->isDirty()) {
            $vinculo->save();
        }

        return $vinculo;
    }


    public function getUuidsByPlanoDeContasUuid(string $planoDeContasUuid): array
    {
        return EmpresaPlanoDeContas::query()
            ->where('plano_de_contas_uuid', $planoDeContasUuid)
            ->pluck('uuid')
            ->all();
    }

    public function deleteByPlanoDeContasUuid(string $planoDeContasUuid): void
    {
        $items = EmpresaPlanoDeContas::query()
            ->where('plano_de_contas_uuid', $planoDeContasUuid)
            ->get();

        foreach ($items as $item) {
            $item->delete();
        }
    }
}
