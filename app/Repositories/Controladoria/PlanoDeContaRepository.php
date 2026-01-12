<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\PlanoDeContas;


class PlanoDeContaRepository
{
    public function create(array $data): PlanoDeContas
    {
        return PlanoDeContas::query()->create($data);
    }
}
