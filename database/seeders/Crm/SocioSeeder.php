<?php

namespace Database\Seeders\Crm;

use Illuminate\Database\Seeder;
use App\Models\Crm\Pessoa;
use App\Models\Crm\Socio;
use App\Models\Crm\SocioVinculo;
use App\Models\Crm\QualificacaoSocio;
use Illuminate\Support\Str;

class SocioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 1. Marca algumas pessoas como sócios (especialização)
     * 2. Cria vínculos de sócios para algumas PJs existentes
     */
    public function run(): void
    {
        // Buscar algumas pessoas jurídicas
        $pessoasJuridicas = Pessoa::where('pf_pj', 'PJ')->take(5)->get();
        
        // Buscar algumas pessoas físicas para serem sócias
        $pessoasFisicas = Pessoa::where('pf_pj', 'PF')->take(10)->get();
        
        // Buscar qualificações
        $qualificacoes = QualificacaoSocio::all();
        
        if ($pessoasJuridicas->isEmpty() || $pessoasFisicas->isEmpty() || $qualificacoes->isEmpty()) {
            return;
        }
        
        foreach ($pessoasJuridicas as $pj) {
            // Cada PJ terá 2-3 sócios
            $sociosParaVincular = $pessoasFisicas->random(min(rand(2, 3), $pessoasFisicas->count()));
            $cotaTotal = 100;
            $numSocios = $sociosParaVincular->count();
            
            foreach ($sociosParaVincular as $index => $pf) {
                // Verificar se já existe vínculo na tabela socio_vinculo
                if (SocioVinculo::where('pessoa_socio_uuid', $pf->uuid)->where('pessoa_juridica_uuid', $pj->uuid)->exists()) {
                    continue;
                }
                
                // Calcular cota (última pessoa fica com o resto para somar 100%)
                if ($index === $numSocios - 1) {
                    $cota = $cotaTotal;
                } else {
                    $cota = rand(20, 50);
                    $cotaTotal -= $cota;
                }
                
                // Atualizar flag socio na pessoa
                $pf->update(['socio' => true]);
                
                // Criar especialização de sócio (se não existir)
                Socio::firstOrCreate(
                    ['pessoa_uuid' => $pf->uuid],
                    ['uuid' => (string) Str::uuid()]
                );
                
                // Criar vínculo na tabela socio_vinculo
                SocioVinculo::create([
                    'uuid' => (string) Str::uuid(),
                    'pessoa_juridica_uuid' => $pj->uuid,
                    'pessoa_socio_uuid' => $pf->uuid,
                    'qualificacao_socio_uuid' => $qualificacoes->random()->uuid,
                    'cota' => $cota,
                ]);
            }
        }
    }
}
