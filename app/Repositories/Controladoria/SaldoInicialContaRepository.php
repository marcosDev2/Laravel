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

    public function findByEmpresaPlanoAndDate(int $empresaPlanoId, string $date)
    {
        return SaldoInicialConta::query()
            ->where('empresa_plano_de_contas_id', $empresaPlanoId)
            ->where('data_referencia', $date)
            ->first();
    }

    // new: upsert por empresa_plano_de_contas_id + data
    public function upsertByEmpresaPlanoId(int $empresaPlanoId, float $saldo, string $dataReferencia): void
    {

        DB::table('controladoria.saldo_inicial_conta')->updateOrInsert(
            [
                'empresa_plano_de_contas_id' => $empresaPlanoId,
                'data_referencia' => $dataReferencia,
            ],
            [
                'saldo' => $saldo,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    public function deleteByEmpresaPlanoDeContasIds(array $ids): void
    {
        $items = SaldoInicialConta::query()
            ->whereIn('empresa_plano_de_contas_id', $ids)
            ->get();

        foreach ($items as $item) {
            $item->delete();
        }
    }
}
