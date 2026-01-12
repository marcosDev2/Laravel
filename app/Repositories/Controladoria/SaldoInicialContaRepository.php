<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\SaldoInicialConta;

class SaldoInicialContaRepository
{
    public function create(array $data): SaldoInicialConta
    {
        return SaldoInicialConta::create($data);
    }

    public function updateOrCreate(array $where, array $data): SaldoInicialConta
    {
        return SaldoInicialConta::updateOrCreate($where, $data);
    }
}
