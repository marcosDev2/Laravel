<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Pessoa;
use App\Models\Crm\QualificacaoSocio;
use App\Models\Crm\Socio;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SocioFactory extends Factory
{
    protected $model = Socio::class;
    
    public function definition(): array
    {
        return [
            'uuid' => Str::uuid(),
            'pessoa_id' => Pessoa::factory(),
            'pessoa_juridica_id' => Pessoa::factory()->state(['pf_pj' => 'PJ']),
            'qualificacao_socio_id' => QualificacaoSocio::factory(),
            'cota' => $this->faker->randomFloat(4, 0, 100),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
