<?php

namespace Database\Seeders\Controladoria\PlanoDeContas;

use App\Models\Controladoria\EmpresaPlanoDeContas;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\SaldoInicialConta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SaldoInicialContaSeeder extends Seeder
{
    public function run(): void
    {
        $dataRef = Carbon::parse('2023-01-01')->toDateString();

        // pega planos bancários
        $planosBancarios = PlanoDeContas::query()
            ->where('conta_bancaria', true)
            ->get(['uuid']);

        $vinculos = EmpresaPlanoDeContas::query()
            ->with('empresa:uuid,pessoa_uuid')
            ->whereIn('plano_de_contas_uuid', $planosBancarios->pluck('uuid'))
            ->get(['uuid', 'empresa_uuid']);

        foreach ($vinculos as $v) {
            SaldoInicialConta::query()->updateOrCreate(
                [
                    'empresa_plano_de_contas_uuid' => $v->uuid,
                    'data_referencia' => $dataRef,
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'empresa_uuid' => $v->empresa_uuid,
                    'uuid_pessoa' => $v->empresa?->pessoa_uuid,
                    'saldo' => 1000,
                ]
            );
        }
    }
}
