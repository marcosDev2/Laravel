<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\HistoricoTipo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;

class UpdateFinanceiroFaturaAction
{
    public function execute(array $data, $id)
    {
        $fatura = FinanceiroFatura::findOrFail($id);

        if (array_key_exists('empresa_id', $data) && empty($data['empresa_id']) && !empty($fatura->empresa_id)) {
            unset($data['empresa_id']);
        }

        if (array_key_exists('tipo', $data) && $data['tipo'] !== null) {
            $data['tipo'] = HistoricoTipo::from((int) $data['tipo'])->value;
        }

        if (array_key_exists('adiantamento', $data)) {
            $data['adiantamento'] = (bool) $data['adiantamento'];
        }

        $fatura->update($data);
        return $fatura->fresh()->load(['anotacoes', 'anexos']);
    }
}
