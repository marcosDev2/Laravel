<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use Illuminate\Support\Str;

class CreateFinanceiroCategoriaAction
{
    public function execute(array $data): FinanceiroCategoria
    {
        if (empty($data['uuid'])) {
            $data['uuid'] = (string) Str::uuid();
        }

        return FinanceiroCategoria::create($data);
    }
}
