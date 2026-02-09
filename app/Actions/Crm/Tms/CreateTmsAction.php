<?php

namespace App\Actions\Crm\Tms;

use App\Models\Crm\Tms;
use Illuminate\Support\Str;

class CreateTmsAction
{
    public function execute(array $data): Tms
    {
        return Tms::create([
            'uuid' => (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
