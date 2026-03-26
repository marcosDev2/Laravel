<?php

namespace App\Repositories\Lancamento;

use App\Enums\LancamentoStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LancamentoRepository
{
    public function findNumeroDocByUuid(string $uuid): ?string
    {
        return DB::table('lancamento.lancamento')
            ->where('uuid', $uuid)
            ->value('numero_doc');
    }

    public function updateByUuid(string $uuid, array $data): int
    {
        return DB::table('lancamento.lancamento')
            ->where('uuid', $uuid)
            ->update($data);
    }

    public function createLancamento(array $data): string
    {
        $uuid = Str::uuid()->toString();
        $now = now();

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $uuid,
            'numero_doc' => $data['numero_doc'],
            'produto_uuid' => $data['produto_uuid'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    public function existsDuplicate(string $transportadoraUuid, string $numeroDoc, string $tipoDocumentoUuid, ?float $valor = null, bool $isRodobras = false): ?string
    {
        $query = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->where('li.transportadora_uuid', $transportadoraUuid)
            ->where('l.numero_doc', $numeroDoc)
            ->where('li.tipo_documento_uuid', $tipoDocumentoUuid)
            ->whereIn('li.lancamento_status', [LancamentoStatus::APROVADO->value, LancamentoStatus::LANCADO->value]);

        if ($isRodobras && $valor !== null) {
            $query->where('li.valor', $valor);
        }

        return $query->value('li.uuid');
    }
}
