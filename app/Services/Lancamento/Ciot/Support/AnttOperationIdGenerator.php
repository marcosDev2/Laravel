<?php

namespace App\Services\Lancamento\Ciot\Support;

use Illuminate\Support\Str;

class AnttOperationIdGenerator
{
    public function generate(): string
    {
        $digits = preg_replace('/\D/', '', hash('sha256', Str::uuid()->toString().microtime(true))) ?: '0';

        return substr(str_pad($digits, 10, '0'), 0, 10);
    }
}
