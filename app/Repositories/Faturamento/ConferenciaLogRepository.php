<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\Conferencia\ConferenciaLog;

class ConferenciaLogRepository
{
    public function create(array $data): ConferenciaLog
    {
        return ConferenciaLog::create($data);
    }
}
