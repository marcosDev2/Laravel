<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\OperacaoPadraoEmpresa;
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

    public function findByOperacaoAndEmpresa(int $operacaoPadraoId, int $empresaId): ?OperacaoPadraoEmpresa
    {
        return OperacaoPadraoEmpresa::query()
            ->where('operacao_padrao_id', $operacaoPadraoId)
            ->where('empresa_id', $empresaId)
            ->first();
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
}
