<?php

namespace Database\Seeders\Controladoria\PlanoDeContas;

use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class HistoricoSeeder extends Seeder
{
    public function run()
    {
        $empresaRepo = app(EmpresaRepository::class);
        $historicoRepo = app(HistoricoRepository::class);
        $planoRepo = app(PlanoDeContaRepository::class);

        // Example company UUIDs to seed for; adjust as needed
        $uuids = [
            '11111111-1111-1111-1111-111111111111',
            '22222222-2222-2222-2222-222222222222',
        ];

        $descricao = 'Lançamento manual';
        $contaDebitoIndice = '1.1.2';
        $contaCreditoIndice = '4.1';

        $contaDebito = $planoRepo->findByIndice($contaDebitoIndice);
        $contaCredito = $planoRepo->findByIndice($contaCreditoIndice);

        foreach ($uuids as $uuid) {
            $empresa = $empresaRepo->findByUuid($uuid);
            $empresaId = $empresa?->id;

            // Prevent duplicates
            if ($historicoRepo->existsDuplicate($empresaId, $descricao, $contaDebito?->id, $contaCredito?->id)) {
                continue;
            }

            $historicoRepo->create([
                'uuid' => (string) Str::uuid(),
                'empresa_id' => $empresaId,
                'descricao' => $descricao,
                'conta_debito_id' => $contaDebito?->id,
                'conta_credito_id' => $contaCredito?->id,
                'created_by' => null,
                'ativo' => true,
            ]);
        }
    }
}
