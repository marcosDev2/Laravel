<?php

namespace Database\Seeders\Pessoa;

use App\Models\Pessoa\Empresa;
use App\Models\Pessoa\Pessoa;
use Illuminate\Database\Seeder;
use Str;

class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        // Empresas fixas para testes/desenvolvimento
        $empresasFixas = [
            ['nome' => 'Empresa Matriz Ltda', 'cnpj' => '11.111.111/0001-11'],
            ['nome' => 'Filial Norte S.A.', 'cnpj' => '22.222.222/0001-22'],
            ['nome' => 'Filial Sul Ltda', 'cnpj' => '33.333.333/0001-33'],
            ['nome' => 'Distribuidora Central', 'cnpj' => '44.444.444/0001-44'],
        ];

        foreach ($empresasFixas as $empresaData) {
            // Cria ou busca a pessoa jurídica
            $pessoa = Pessoa::query()->firstOrCreate(
                ['cpf_cnpj' => $empresaData['cnpj']],
                [
                    'uuid' => Str::uuid(),
                    'pf_pj' => 'PJ',
                    'nome' => $empresaData['nome'],
                    'cliente' => false,
                    'fornecedor' => false,
                    'ativo' => true,
                ]
            );

            // Cria a empresa vinculada
            Empresa::query()->firstOrCreate(
                ['pessoa_id' => $pessoa->id],
                [
                    'uuid' => Str::uuid(),
                    'ativo' => true,
                ]
            );
        }

        // Cria mais empresas a partir de pessoas PJ existentes que ainda não são empresas
        $pessoasPjSemEmpresa = Pessoa::query()
            ->where('pf_pj', 'PJ')
            ->whereDoesntHave('empresa')
            ->limit(10)
            ->get();

        foreach ($pessoasPjSemEmpresa as $pessoa) {
            Empresa::query()->firstOrCreate(
                ['pessoa_id' => $pessoa->id],
                [
                    'uuid' => Str::uuid(),
                    'ativo' => true,
                ]
            );
        }
    }
}
