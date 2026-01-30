<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\EmpresaPlanoDeContas;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class EmpresaPlanoDeContasRepository
{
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
    public function syncByPlanoUuid(string $planoUuid, array $empresaUuids): array
    {
        $existing = $this->getByPlanoUuid($planoUuid);
        $existingEmpresaUuids = $existing->pluck('empresa_uuid')->all();

        $removedUuids = [];

        foreach ($existing as $v) {
            if (!in_array($v->empresa_uuid, $empresaUuids, true)) {
                $removedUuids[] = $v->uuid;
                $v->delete();
                continue;
            }

            if (!$v->ativo) {
                $v->ativo = true;
                $v->save();
            }
        }

        $toCreate = array_diff($empresaUuids, $existingEmpresaUuids);
        foreach ($toCreate as $empresaUuid) {
            EmpresaPlanoDeContas::create([
                'uuid' => (string) Str::uuid(),
                'empresa_uuid' => $empresaUuid,
                'plano_de_contas_uuid' => $planoUuid,
                'ativo' => true,
            ]);
        }

        return $removedUuids;
    }

    // new: garante e retorna o vínculo (firstOrCreate)
    public function firstOrCreateByEmpresaAndPlano(string $empresaUuid, string $planoUuid): EmpresaPlanoDeContas
    {
        return EmpresaPlanoDeContas::query()->firstOrCreate(
            ['empresa_uuid' => $empresaUuid, 'plano_de_contas_uuid' => $planoUuid],
            [
                'uuid' => (string) Str::uuid(),
                'ativo' => true,
            ]
        );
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
