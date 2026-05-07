<?php

namespace App\Repositories\Lancamento;

use App\Models\Lancamento\EstornoLog;

class EstornoLogRepository
{
    public function create(array $payload): EstornoLog
    {
        return EstornoLog::create($payload);
    }
}
