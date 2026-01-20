<?php

namespace App\Actions\Crm\Empresa;

use App\Models\Crm\Empresa;

class ListEmpresaAction
{
    public function execute()
    {
        return Empresa::query()->select('*')->get();
    }
}