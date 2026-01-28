<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;

class UpdateFinanceiroCategoriaAction
{
    public function execute(array $data, string $uuid): FinanceiroCategoria
    {
        $categoria = FinanceiroCategoria::where('uuid', $uuid)->firstOrFail();
        $categoria->update($data);
        return $categoria;
    }
}
