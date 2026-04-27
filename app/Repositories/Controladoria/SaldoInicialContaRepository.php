<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\SaldoInicialConta;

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
    public function upsertByEmpresaPlanoUuid(
        string $empresaPlanoUuid,
        float $saldo,
        string $dataReferencia,
        ?string $empresaUuid = null,
        ?string $uuidPessoa = null
    ): void
    {
        SaldoInicialConta::updateOrCreate(
            [
                'empresa_plano_de_contas_uuid' => $empresaPlanoUuid,
                'data_referencia' => $dataReferencia,
            ],
            [
                'empresa_uuid' => $empresaUuid,
                'uuid_pessoa' => $uuidPessoa,
                'saldo' => $saldo,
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
