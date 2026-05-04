<?php

namespace App\Repositories\Lancamento;

use App\Enums\LancamentoStatus;
use App\Models\Lancamento\Lancamento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LancamentoRepository
{
    public function findNumeroDocByUuid(string $uuid): ?string
    {
        return Lancamento::query()
            ->where('uuid', $uuid)
            ->value('numero_doc');
    }

    public function findNumeroUnicoByUuid(string $uuid): ?int
    {
        $numeroUnico = Lancamento::query()
            ->where('uuid', $uuid)
            ->value('numero_unico');

        return is_numeric($numeroUnico) ? (int) $numeroUnico : null;
    }

    public function updateByUuid(string $uuid, array $data): int
    {
        return Lancamento::query()
            ->where('uuid', $uuid)
            ->update($data);
    }

    public function createLancamento(array $data): string
    {
        $payload = [
            'uuid' => $data['uuid'] ?? Str::uuid()->toString(),
            'numero_doc' => $data['numero_doc'],
            'produto_uuid' => $data['produto_uuid'],
        ];

        if (array_key_exists('numero_unico', $data) && $data['numero_unico'] !== null) {
            $payload['numero_unico'] = $data['numero_unico'];
        }

        $lancamento = Lancamento::create($payload);

        return $lancamento->uuid;
    }

    public function findProdutoServicoByUuid(string $uuid): ?object
    {
        return DB::table('comercial.produto_servicos')
            ->select(['uuid', 'nome', 'codigo', 'ativo'])
            ->where('uuid', $uuid)
            ->first();
    }

    public function findProdutoServicoByCodigo(string $codigo): ?object
    {
        return DB::table('comercial.produto_servicos')
            ->select(['uuid', 'nome', 'codigo', 'ativo'])
            ->whereRaw('upper(codigo) = ?', [strtoupper(trim($codigo))])
            ->first();
    }

    public function existsDuplicate(
        string $transportadoraUuid,
        string $numeroDoc,
        string $tipoDocumentoUuid,
        ?float $valor = null,
        bool $isRodobras = false,
        ?string $ignoreLancamentoItemUuid = null,
    ): ?string
    {
        if ($isRodobras && $valor === null) {
            return null;
        }

        $query = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->where('li.transportadora_uuid', $transportadoraUuid)
            ->where('l.numero_doc', $numeroDoc)
            ->where('li.tipo_documento_uuid', $tipoDocumentoUuid)
            ->whereIn('li.lancamento_status', [LancamentoStatus::APROVADO->value, LancamentoStatus::LANCADO->value]);

        if (is_string($ignoreLancamentoItemUuid) && $ignoreLancamentoItemUuid !== '') {
            $query->where('li.uuid', '<>', $ignoreLancamentoItemUuid);
        }

        if ($isRodobras && $valor !== null) {
            $query->where('li.valor', $valor);
        }

        return $query->value('li.uuid');
    }
}
