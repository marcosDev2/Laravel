<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;


class ShowFinanceiroCategoriaAction
{
    public function execute(string $uuid): array
    {
        $item = FinanceiroCategoria::where('uuid', $uuid)->firstOrFail();

        return [
            'data' => [
                'id' => $item->id,
                'uuid' => $item->uuid,
                'descricao' => $item->descricao,
                'tipo' => $item->tipo,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ];
    }
}
