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
        $empresaMap = $empresas->mapWithKeys(fn ($empresa) => [
            $empresa->uuid => $empresa->pessoa_uuid,
        ])->all();

        if ($empresas->isEmpty()) {
            return;
        }
        // collect analytical accounts (non-synthetic) to use as debit/credit
        $planos = \App\Models\Controladoria\PlanoDeContas::query()
            ->where('conta_sintetica', false)
            ->select('uuid', 'indice')
            ->get();

        if ($planos->isEmpty()) {
            return;
        }

        $indices = $planos->pluck('uuid', 'indice')->all(); // [indice => uuid]

        $historico = \App\Models\Controladoria\Historico::query()->firstOrNew([
            'uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9c',
        ]);

        $historico->fill([
            'descricao' => 'Historico de teste estatico',
            'tipo' => 1,
            'conta_debito_uuid' => $planos->first()->uuid,
            'conta_credito_uuid' => $planos->last()->uuid,
            'created_by' => null,
            'ativo' => true,
        ]);

        $historico->save();
        $historicoRepo->attachEmpresas($historico, $empresaMap);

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

            $contaDebitoUuid = $indices[$debIndex] ?? null;
            $contaCreditoUuid = $indices[$credIndex] ?? null;

            // choose 1-3 empresas to attach
            $empresaUuids = $empresas->random(min(3, $empresas->count()))->pluck('uuid')->all();
            $empresaSubsetMap = array_intersect_key($empresaMap, array_flip($empresaUuids));

            // Avoid creating exact duplicates for same empresa(s)
            $skip = false;
            foreach ($empresaUuids as $empresaUuid) {
                if ($historicoRepo->existsDuplicate($empresaUuid, $descricao, $contaDebitoUuid, $contaCreditoUuid)) {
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
                'tipo' => rand(0, 1),
                'conta_debito_uuid' => $contaDebitoUuid,
                'conta_credito_uuid' => $contaCreditoUuid,
                'created_by' => null,
                'ativo' => true,
            ]);

            $historicoRepo->attachEmpresas($historico, $empresaSubsetMap);
        }
    }
}
