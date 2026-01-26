<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;


class ListFinanceiroCategoriaAction
{
    public function execute(array $params = [])
    {
        $perPage = $params['per_page'] ?? 15;
        $paginator = FinanceiroCategoria::paginate($perPage);

        return [
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'from' => $paginator->firstItem(),
                'last_page' => $paginator->lastPage(),
                'path' => $paginator->path(),
                'per_page' => $paginator->perPage(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
        ];
    }
}
