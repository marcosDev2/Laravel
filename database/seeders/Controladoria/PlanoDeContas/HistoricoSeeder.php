<?php

namespace Database\Seeders\Controladoria\PlanoDeContas;


use App\Repositories\Crm\Empresa\EmpresaRepository;

use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use Database\Seeders\Support\EnsuresEmpresas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class HistoricoSeeder extends Seeder
{
    use EnsuresEmpresas;

    public function run()
    {
        $historicoRepo = app(HistoricoRepository::class);
        $planoRepo = app(PlanoDeContaRepository::class);

        $empresas = $this->ensureEmpresas(2)->take(2);

        if ($empresas->isEmpty()) {
            return;
        }
        // collect analytical accounts (non-synthetic) to use as debit/credit
        $planos = \App\Models\Controladoria\PlanoDeContas::query()
            ->where('conta_sintetica', false)
            ->select('id', 'indice')
            ->get();

        if ($planos->isEmpty()) {
            return;
        }

        $indices = $planos->pluck('id', 'indice')->all(); // [indice => id]

        $historico = $historicoRepo->create([
            'uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9c',
            'descricao' => 'Historico de teste estatico',
            'tipo' => 1,
            'conta_debito_id' => $planos->first()->id,
            'conta_credito_id' => $planos->last()->id,
            'created_by' => null,
            'ativo' => true,
        ]);
        $historicoRepo->attachEmpresas($historico, $empresas->pluck('id')->all());

        // create 50 historicos
        for ($i = 1; $i <= 50; $i++) {
            $descricao = "Historico de teste #{$i}";

            // pick random debit and credit different indices
            $indiceKeys = array_keys($indices);
            $debIndex = $indiceKeys[array_rand($indiceKeys)];
            $credIndex = $debIndex;
            if (count($indiceKeys) > 1) {
                while ($credIndex === $debIndex) {
                    $credIndex = $indiceKeys[array_rand($indiceKeys)];
                }
            }

            $contaDebitoId = $indices[$debIndex] ?? null;
            $contaCreditoId = $indices[$credIndex] ?? null;

            // choose 1-3 empresas to attach
            $empresaIds = $empresas->random(min(3, $empresas->count()))->pluck('id')->all();

            // Avoid creating exact duplicates for same empresa(s)
            $skip = false;
            foreach ($empresaIds as $empresaId) {
                if ($historicoRepo->existsDuplicate($empresaId, $descricao, $contaDebitoId, $contaCreditoId)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }

            $historico = $historicoRepo->create([
                'uuid' => (string) Str::uuid(),
                'descricao' => $descricao,
                'tipo' => rand(0, 2),
                'conta_debito_id' => $contaDebitoId,
                'conta_credito_id' => $contaCreditoId,
                'created_by' => null,
                'ativo' => true,
            ]);

            $historicoRepo->attachEmpresas($historico, $empresaIds);
        }
    }
}
