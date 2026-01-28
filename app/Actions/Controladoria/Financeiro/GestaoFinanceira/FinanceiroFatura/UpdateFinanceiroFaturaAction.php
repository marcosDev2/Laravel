<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\HistoricoTipo;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;

class UpdateFinanceiroFaturaAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(array $data, $id)
    {
        $fatura = $this->repository->findByIdOrUuidOrFail($id);

        if (array_key_exists('empresa_id', $data) && empty($data['empresa_id']) && !empty($fatura->empresa_id)) {
            unset($data['empresa_id']);
        }

        if (array_key_exists('tipo', $data) && $data['tipo'] !== null) {
            $data['tipo'] = HistoricoTipo::from((int) $data['tipo'])->value;
        }

        if (array_key_exists('adiantamento', $data)) {
            $data['adiantamento'] = (bool) $data['adiantamento'];
        }

        $this->repository->update($fatura, $data);

        return $fatura->fresh()->load(['anotacoes', 'anexos']);
    }
}
