<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\PlanoDeContasDadosBancarios;
use Illuminate\Support\Str;

class PlanoDeContasDadosBancariosRepository
{
    public function sync(string $planoUuid, array $records, array $deletedUuids = []): void
    {
        if (!empty($deletedUuids)) {
            PlanoDeContasDadosBancarios::query()
                ->where('plano_de_contas_uuid', $planoUuid)
                ->whereIn('uuid', $deletedUuids)
                ->delete();
        }

        if (empty($records)) {
            return;
        }

        foreach ($records as $record) {
            $payload = $this->mapPayload($planoUuid, $record);
            $uuid = $record['uuid'] ?? null;

            if ($uuid) {
                PlanoDeContasDadosBancarios::query()
                    ->where('uuid', $uuid)
                    ->where('plano_de_contas_uuid', $planoUuid)
                    ->update($payload);
                continue;
            }

            PlanoDeContasDadosBancarios::query()->create(array_merge(
                ['uuid' => (string) Str::uuid()],
                $payload
            ));
        }
    }

    public function deleteByPlanoUuid(string $planoUuid): void
    {
        PlanoDeContasDadosBancarios::query()
            ->where('plano_de_contas_uuid', $planoUuid)
            ->delete();
    }

    private function mapPayload(string $planoUuid, array $data): array
    {
        return [
            'plano_de_contas_uuid' => $planoUuid,
            'banco_uuid' => $data['banco_uuid'] ?? null,
            'agencia' => $data['agencia'] ?? null,
            'agencia_digito' => $data['agencia_digito'] ?? null,
            'conta' => $data['conta'] ?? null,
            'conta_digito' => $data['conta_digito'] ?? null,
            'data_saldo_inicial' => $data['data_saldo_inicial'] ?? null,
            'saldo_inicial' => isset($data['saldo_inicial']) ? (float) $data['saldo_inicial'] : null,
        ];
    }
}
