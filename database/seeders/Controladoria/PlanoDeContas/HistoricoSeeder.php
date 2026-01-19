<?php

namespace Database\Seeders\Controladoria\PlanoDeContas;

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

        $descricao = 'Lançamento manual';
        $contaDebitoIndice = '1.1.2';
        $contaCreditoIndice = '4.1';

        $contaDebito = $planoRepo->findByIndice($contaDebitoIndice);
        $contaCredito = $planoRepo->findByIndice($contaCreditoIndice);

        foreach ($empresas as $empresa) {
            $empresaId = $empresa->id;

            // Prevent duplicates
            if ($historicoRepo->existsDuplicate($empresaId, $descricao, $contaDebito?->id, $contaCredito?->id)) {
                continue;
            }

            $historico = $historicoRepo->create([
                'uuid' => (string) Str::uuid(),
                'descricao' => $descricao,
                'conta_debito_id' => $contaDebito?->id,
                'conta_credito_id' => $contaCredito?->id,
                'created_by' => null,
                'ativo' => true,
            ]);

            $historicoRepo->attachEmpresas($historico, [$empresaId]);
        }
    }
}
