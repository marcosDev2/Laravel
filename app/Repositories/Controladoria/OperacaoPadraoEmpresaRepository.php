<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\OperacaoPadraoEmpresa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OperacaoPadraoEmpresaRepository
{
    public function create(array $data): OperacaoPadraoEmpresa
    {
        return DB::transaction(fn () => OperacaoPadraoEmpresa::create($data));
    }

    public function findByUuid(string $uuid): ?OperacaoPadraoEmpresa
    {
        return OperacaoPadraoEmpresa::query()->where('uuid', $uuid)->first();
    }

    public function findByOperacaoAndEmpresa(string $operacaoPadraoUuid, string $empresaUuid): ?OperacaoPadraoEmpresa
    {
        return OperacaoPadraoEmpresa::query()
            ->where('operacao_padrao_uuid', $operacaoPadraoUuid)
            ->where('empresa_uuid', $empresaUuid)
            ->first();
    }

    public function findAtivoByOperacaoAndEmpresa(string $operacaoPadraoUuid, string $empresaUuid): ?OperacaoPadraoEmpresa
    {
        return OperacaoPadraoEmpresa::query()
            ->where('operacao_padrao_uuid', $operacaoPadraoUuid)
            ->where('empresa_uuid', $empresaUuid)
            ->where('ativo', true)
            ->first();
    }

    public function findAtivoByUuidAndEmpresa(string $uuid, string $empresaUuid): ?OperacaoPadraoEmpresa
    {
        return OperacaoPadraoEmpresa::query()
            ->where('uuid', $uuid)
            ->where('empresa_uuid', $empresaUuid)
            ->where('ativo', true)
            ->first();
    }

    public function listByEmpresaUuid(string $empresaUuid): Collection
    {
        return OperacaoPadraoEmpresa::query()
            ->with([
                'operacao',
                'historico',
                'centroDeCusto',
                'contaDebito',
                'contaCredito',
                'contaFluxo',
            ])
            ->where('empresa_uuid', $empresaUuid)
            ->orderByDesc('created_at')
            ->get();
    }

    public function listByUuidPessoa(string $uuidPessoa): Collection
    {
        return OperacaoPadraoEmpresa::query()
            ->with([
                'operacao',
                'historico',
                'centroDeCusto',
                'contaDebito',
                'contaCredito',
                'contaFluxo',
            ])
            ->where('uuid_pessoa', $uuidPessoa)
            ->orderByDesc('created_at')
            ->get();
    }

    public function update(OperacaoPadraoEmpresa $model, array $data): OperacaoPadraoEmpresa
    {
        $model->fill($data);
        $model->save();
        return $model;
    }

    public function deleteByUuid(string $uuid): void
    {
        $model = $this->findByUuid($uuid);
        if ($model) {
            $model->delete();
        }
    }

    public function existsByHistoricoUuid(string $historicoUuid): bool
    {
        return OperacaoPadraoEmpresa::query()
            ->where('historico_uuid', $historicoUuid)
            ->exists();
    }

    public function existsByContaFluxoUuid(string $contaFluxoUuid): bool
    {
        return OperacaoPadraoEmpresa::query()
            ->where('conta_fluxo_uuid', $contaFluxoUuid)
            ->exists();
    }
}
