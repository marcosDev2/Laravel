<?php

namespace Database\Seeders\Crm;

use App\Models\Crm\Estado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EstadoSeeder extends Seeder
{
    public function run(): void
    {
        $estados = [
            ['nome' => 'Rondônia', 'uf' => 'RO', 'ibge_cod' => 11],
            ['nome' => 'Acre', 'uf' => 'AC', 'ibge_cod' => 12],
            ['nome' => 'Amazonas', 'uf' => 'AM', 'ibge_cod' => 13],
            ['nome' => 'Roraima', 'uf' => 'RR', 'ibge_cod' => 14],
            ['nome' => 'Pará', 'uf' => 'PA', 'ibge_cod' => 15],
            ['nome' => 'Amapá', 'uf' => 'AP', 'ibge_cod' => 16],
            ['nome' => 'Tocantins', 'uf' => 'TO', 'ibge_cod' => 17],
            ['nome' => 'Maranhão', 'uf' => 'MA', 'ibge_cod' => 21],
            ['nome' => 'Piauí', 'uf' => 'PI', 'ibge_cod' => 22],
            ['nome' => 'Ceará', 'uf' => 'CE', 'ibge_cod' => 23],
            ['nome' => 'Rio Grande do Norte', 'uf' => 'RN', 'ibge_cod' => 24],
            ['nome' => 'Paraíba', 'uf' => 'PB', 'ibge_cod' => 25],
            ['nome' => 'Pernambuco', 'uf' => 'PE', 'ibge_cod' => 26],
            ['nome' => 'Alagoas', 'uf' => 'AL', 'ibge_cod' => 27],
            ['nome' => 'Sergipe', 'uf' => 'SE', 'ibge_cod' => 28],
            ['nome' => 'Bahia', 'uf' => 'BA', 'ibge_cod' => 29],
            ['nome' => 'Minas Gerais', 'uf' => 'MG', 'ibge_cod' => 31],
            ['nome' => 'Espírito Santo', 'uf' => 'ES', 'ibge_cod' => 32],
            ['nome' => 'Rio de Janeiro', 'uf' => 'RJ', 'ibge_cod' => 33],
            ['nome' => 'São Paulo', 'uf' => 'SP', 'ibge_cod' => 35],
            ['nome' => 'Paraná', 'uf' => 'PR', 'ibge_cod' => 41],
            ['nome' => 'Santa Catarina', 'uf' => 'SC', 'ibge_cod' => 42],
            ['nome' => 'Rio Grande do Sul', 'uf' => 'RS', 'ibge_cod' => 43],
            ['nome' => 'Mato Grosso do Sul', 'uf' => 'MS', 'ibge_cod' => 50],
            ['nome' => 'Mato Grosso', 'uf' => 'MT', 'ibge_cod' => 51],
            ['nome' => 'Goiás', 'uf' => 'GO', 'ibge_cod' => 52],
            ['nome' => 'Distrito Federal', 'uf' => 'DF', 'ibge_cod' => 53],
            ['nome' => 'Sem estado', 'uf' => 'XX', 'ibge_cod' => 99],
        ];

        foreach ($estados as $estado) {
            Estado::updateOrCreate(['uf' => $estado['uf']], array_merge($estado, ['uuid' => (string) Str::uuid()]));
        }
    }
}
