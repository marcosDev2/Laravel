<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\TabelaDeApoio\TipoFaturamento;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamentoDia;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamentoExecucaoDia;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamentoOrigemDocumento;
use Illuminate\Pagination\LengthAwarePaginator;

class TipoFaturamentoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = TipoFaturamento::query()->with(['dias.planoPagamento', 'dias.execucaoDias', 'origemDocumentos']);

        if (!empty($params['nome'])) {
            $nome = trim((string) $params['nome']);
            if ($nome !== '') {
                $query->where('nome', 'ilike', '%' . $nome . '%');
            }
        }

        if (!empty($params['origem'])) {
            $origem = strtoupper(trim((string) $params['origem']));
            if (in_array($origem, ['EMISSAO', 'CONSUMO'], true)) {
                $query->whereHas('origemDocumentos', fn ($origemQuery) => $origemQuery->where('nome_origem', $origem));
            }
        }

        $ativoFilter = $this->normalizeBooleanFilter($params['ativo'] ?? null);
        if ($ativoFilter === true || $ativoFilter === false) {
            $query->where('ativo', $ativoFilter);
        }

        return $query->orderBy('nome')->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): TipoFaturamento
    {
        return TipoFaturamento::query()
            ->with(['dias.planoPagamento', 'dias.execucaoDias', 'origemDocumentos'])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function existsByNome(string $nome, ?string $ignoreUuid = null): bool
    {
        return TipoFaturamento::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): TipoFaturamento
    {
        return TipoFaturamento::query()->create($data);
    }

    public function update(TipoFaturamento $tipoFaturamento, array $data): TipoFaturamento
    {
        $tipoFaturamento->fill($data);
        $tipoFaturamento->save();

        return $tipoFaturamento->refresh();
    }

    public function replaceDias(TipoFaturamento $tipoFaturamento, array $diasPayload): TipoFaturamento
    {
        $existingDiaUuids = $tipoFaturamento->dias()->pluck('uuid')->all();

        if (!empty($existingDiaUuids)) {
            TipoFaturamentoExecucaoDia::query()
                ->whereIn('tipo_faturamento_dia_uuid', $existingDiaUuids)
                ->delete();

            TipoFaturamentoDia::query()
                ->whereIn('uuid', $existingDiaUuids)
                ->delete();
        }

        foreach ($diasPayload as $diaPayload) {
            $tipoFaturamentoDia = $tipoFaturamento->dias()->create([
                'dias' => (int) $diaPayload['dia'],
                'plano_pagamento_uuid' => $diaPayload['plano_pagamento_uuid'],
            ]);

            foreach ($diaPayload['execucao_dias'] as $execucaoDia) {
                $tipoFaturamentoDia->execucaoDias()->create([
                    'dias' => (int) $execucaoDia,
                ]);
            }
        }

        return $tipoFaturamento->refresh()->load(['dias.planoPagamento', 'dias.execucaoDias', 'origemDocumentos']);
    }

    public function replaceOrigemDocumentos(TipoFaturamento $tipoFaturamento, array $origensPayload): TipoFaturamento
    {
        TipoFaturamentoOrigemDocumento::query()
            ->where('tipo_faturamento_uuid', $tipoFaturamento->uuid)
            ->delete();

        foreach ($origensPayload as $origemPayload) {
            foreach ($origemPayload['documentos_uuid'] as $documentoUuid) {
                $tipoFaturamento->origemDocumentos()->create([
                    'nome_origem' => $origemPayload['nome_origem'],
                    'tipo_documento_uuid' => $documentoUuid,
                ]);
            }
        }

        return $tipoFaturamento->refresh()->load(['dias.planoPagamento', 'dias.execucaoDias', 'origemDocumentos']);
    }

    public function delete(TipoFaturamento $tipoFaturamento): void
    {
        $tipoFaturamento->delete();
    }

    private function normalizeBooleanFilter($raw): ?bool
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_bool($raw)) {
            return $raw;
        }

        $value = strtolower((string) $raw);
        if (in_array($value, ['1', 'true', 'ativo', 'yes'], true)) {
            return true;
        }

        if (in_array($value, ['0', 'false', 'inativo', 'no'], true)) {
            return false;
        }

        return null;
    }
}
