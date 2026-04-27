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

    // new: obter vínculos por plano
    public function getByPlanoUuid(string $planoUuid): Collection
    {
        return EmpresaPlanoDeContas::query()
            ->where('plano_de_contas_uuid', $planoUuid)
            ->get();
    }

    // new: sincroniza vínculos (mantém apenas os informados). Retorna UUIDs removidos.
    public function syncByPlanoUuid(string $planoUuid, array $empresaMap): array
    {
        $existing = $this->getByPlanoUuid($planoUuid);
        $existingEmpresaUuids = $existing->pluck('empresa_uuid')->all();
        $empresaUuids = array_keys($empresaMap);

        $removedUuids = [];

        foreach ($existing as $v) {
            if (!in_array($v->empresa_uuid, $empresaUuids, true)) {
                $removedUuids[] = $v->uuid;
                $v->delete();
                continue;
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

    // new: garante e retorna o vínculo (firstOrCreate)
    public function firstOrCreateByEmpresaAndPlano(
        string $empresaUuid,
        string $planoUuid,
        ?string $uuidPessoa = null
    ): EmpresaPlanoDeContas
    {
        $vinculo = EmpresaPlanoDeContas::query()->firstOrCreate(
            ['empresa_uuid' => $empresaUuid, 'plano_de_contas_uuid' => $planoUuid],
            [
                'uuid' => (string) Str::uuid(),
                'uuid_pessoa' => $uuidPessoa,
                'ativo' => true,
            ]
        );

        if ($uuidPessoa !== null && $vinculo->uuid_pessoa !== $uuidPessoa) {
            $vinculo->uuid_pessoa = $uuidPessoa;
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
