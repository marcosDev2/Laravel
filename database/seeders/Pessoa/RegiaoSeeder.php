<?php

namespace  Database\Seeders\Pessoa;

use App\Models\Pessoa\Regiao;
use Illuminate\Database\Seeder;

class RegiaoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Regiões brasileiras mais comuns
        $regioesReais = [
            'Norte - Amazonas',
            'Norte - Pará',
            'Norte - Acre',
            'Norte - Rondônia',
            'Norte - Roraima',
            'Norte - Amapá',
            'Norte - Tocantins',
            'Nordeste - Bahia',
            'Nordeste - Pernambuco',
            'Nordeste - Ceará',
            'Nordeste - Maranhão',
            'Nordeste - Paraíba',
            'Nordeste - Rio Grande do Norte',
            'Nordeste - Alagoas',
            'Nordeste - Sergipe',
            'Nordeste - Piauí',
            'Centro-Oeste - Goiás',
            'Centro-Oeste - Mato Grosso',
            'Centro-Oeste - Mato Grosso do Sul',
            'Centro-Oeste - Distrito Federal',
            'Sudeste - São Paulo',
            'Sudeste - Rio de Janeiro',
            'Sudeste - Minas Gerais',
            'Sudeste - Espírito Santo',
            'Sul - Paraná',
            'Sul - Santa Catarina',
            'Sul - Rio Grande do Sul',
        ];

        foreach ($regioesReais as $regiao) {
            Regiao::query()->updateOrCreate(
                ['nome' => $regiao],
                [
                    'uuid' => \Str::uuid(),
                    'ativo' => true,
                ]
            );
        }

        // Adiciona mais regiões fictícias via factory
        Regiao::factory()->count(25)->create();
    }
}
