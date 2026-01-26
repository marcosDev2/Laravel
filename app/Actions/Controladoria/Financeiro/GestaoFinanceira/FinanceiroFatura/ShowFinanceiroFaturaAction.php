<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use DomainException;


class ShowFinanceiroFaturaAction
{
    public function execute(string $uuid)
    {
        $item = FinanceiroFatura::query()->where('uuid', $uuid)->first();

        if (!$item) {
            throw new DomainException('Centro de custo não encontrado.');
        }

        return [
            'data' => [
                'uuid' => $item->uuid,
                'empresa_id' => $item->empresa_id,
                'descricao' => $item->descricao,
                'ativo' => (bool) $item->ativo,
            ]
        ];
    }
}
