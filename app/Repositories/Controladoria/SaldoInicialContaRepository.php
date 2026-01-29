<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\SaldoInicialConta;
use DB;

class SaldoInicialContaRepository
{
    public function create(array $data): SaldoInicialConta
    {
        return SaldoInicialConta::create($data);
    }

    public function updateOrCreate(array $where, array $data): SaldoInicialConta
    {
        return SaldoInicialConta::updateOrCreate($where, $data);
    }

    public function findByEmpresaPlanoAndDate(string $empresaPlanoUuid, string $date)
    {
        return SaldoInicialConta::query()
            ->where('empresa_plano_de_contas_uuid', $empresaPlanoUuid)
            ->where('data_referencia', $date)
            ->first();
    }

    // new: upsert por empresa_plano_de_contas_uuid + data
    public function upsertByEmpresaPlanoUuid(string $empresaPlanoUuid, float $saldo, string $dataReferencia, ?string $empresaUuid = null): void
    {

        DB::table('controladoria.saldo_inicial_conta')->updateOrInsert(
            [
                'empresa_plano_de_contas_uuid' => $empresaPlanoUuid,
                'data_referencia' => $dataReferencia,
            ],
            [
                'empresa_uuid' => $empresaUuid,
                'saldo' => $saldo,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    public function deleteByEmpresaPlanoDeContasUuids(array $uuids): void
    {
        $items = SaldoInicialConta::query()
            ->whereIn('empresa_plano_de_contas_uuid', $uuids)
            ->get();

        foreach ($items as $item) {
            $item->delete();
        }
    }
}
