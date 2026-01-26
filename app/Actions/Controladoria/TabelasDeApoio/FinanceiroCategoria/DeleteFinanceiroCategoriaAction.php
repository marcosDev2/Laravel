<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;


class DeleteFinanceiroCategoriaAction
{
    public function execute(string $uuid): void
    {
        $categoria = FinanceiroCategoria::where('uuid', $uuid)->firstOrFail();
        $categoria->delete();
    }
}
