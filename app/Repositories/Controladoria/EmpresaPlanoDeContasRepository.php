<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\EmpresaPlanoDeContas;
use Illuminate\Database\Eloquent\Collection;

class EmpresaPlanoDeContasRepository
{
    public function existsByEmpresaAndIndice(int $empresaId, string $indice): bool
    {
        return EmpresaPlanoDeContas::query()
            ->where('empresa_id', $empresaId)
            ->whereHas('planoDeContas', fn($q) => $q->where('indice', $indice))
            ->exists();
    }

    public function firstOrCreate(array $where, array $payload = []): EmpresaPlanoDeContas
    {
        return EmpresaPlanoDeContas::query()->firstOrCreate($where, $payload);
    }

    // new: obter vínculos por plano
    public function getByPlanoId(int $planoId): Collection
    {
        return EmpresaPlanoDeContas::query()
            ->where('plano_de_contas_id', $planoId)
            ->get();
    }

    // new: sincroniza vínculos (ativa os informados, desativa os restantes, cria os faltantes)
    public function syncByPlanoId(int $planoId, array $empresaIds): void
    {
        $existing = $this->getByPlanoId($planoId);
        $existingEmpresaIds = $existing->pluck('empresa_id')->all();

        foreach ($existing as $v) {
            $shouldBeActive = in_array($v->empresa_id, $empresaIds, true);
            if ($v->ativo !== $shouldBeActive) {
                $v->ativo = $shouldBeActive;
                $v->save();
            }
        }

        $toCreate = array_diff($empresaIds, $existingEmpresaIds);
        foreach ($toCreate as $empresaId) {
            EmpresaPlanoDeContas::create([
                'empresa_id' => $empresaId,
                'plano_de_contas_id' => $planoId,
                'ativo' => true,
            ]);
        }
    }

    // new: garante e retorna o vínculo (firstOrCreate)
    public function firstOrCreateByEmpresaAndPlano(int $empresaId, int $planoId): EmpresaPlanoDeContas
    {
        return EmpresaPlanoDeContas::query()->firstOrCreate(
            ['empresa_id' => $empresaId, 'plano_de_contas_id' => $planoId],
            ['ativo' => true]
        );
    }


    public function getIdsByPlanoDeContasId(int $planoDeContasId): array
    {
        return EmpresaPlanoDeContas::query()
            ->where('plano_de_contas_id', $planoDeContasId)
            ->pluck('id')
            ->all();
    }

    public function deleteByPlanoDeContasId(int $planoDeContasId): void
    {
        EmpresaPlanoDeContas::query()
            ->where('plano_de_contas_id', $planoDeContasId)
            ->delete(); // soft delete se usar SoftDeletes
    }
}
