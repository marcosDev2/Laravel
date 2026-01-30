<?php

namespace Database\Seeders\Controladoria\Financeiro;

use App\Models\Controladoria\Financeiro\StatusFaturaPersonalizado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StatusFaturaPersonalizadoSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 50; $i++) {
            $descricao = 'Status Personalizado ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);

            StatusFaturaPersonalizado::query()->firstOrCreate(
                ['descricao' => $descricao],
                ['uuid' => Str::uuid()->toString()]
            );
        }
    }
}
