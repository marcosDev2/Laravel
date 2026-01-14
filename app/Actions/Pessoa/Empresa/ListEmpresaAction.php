<?php

namespace App\Actions\Pessoa\Empresa;

use App\Models\Pessoa\Empresa;

class ListEmpresaAction
{
    public function execute()
    {
        return Empresa::query()->select('*')->get();
    }
}