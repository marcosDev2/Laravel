<?php

namespace Database\Seeders\Controladoria\PlanoDeContas;

use App\Models\Controladoria\EmpresaPlanoDeContas;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\SaldoInicialConta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class SaldoInicialContaSeeder extends Seeder
{
    public function run(): void
    {
        $dataRef = Carbon::parse('2023-01-01')->toDateString();

        // pega planos bancários
        $planosBancarios = PlanoDeContas::query()
            ->where('conta_bancaria', true)
            ->get(['id']);

        $vinculos = EmpresaPlanoDeContas::query()
            ->whereIn('plano_de_contas_id', $planosBancarios->pluck('id'))
            ->get(['id', 'empresa_id', 'plano_de_contas_id']);

        foreach ($vinculos as $v) {
            SaldoInicialConta::query()->updateOrCreate(
                [
                    'empresa_plano_de_contas_id' => $v->id,
                    'data_referencia' => now()->startOfYear(), // ou sua data fixa
                ],
                [
                    'saldo' => 1000,
                ]
            );
        }
    }
}
