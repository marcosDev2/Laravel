<?php

namespace Database\Seeders\Crm;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Seeder;
use Str;

class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        // Empresas fixas para testes/desenvolvimento
        $empresasFixas = [
            [
                'nome' => 'Empresa Matriz Ltda',
                'cnpj' => '11.111.111/0001-11',
                'pessoa_uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9e',
                'empresa_uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f'
            ],
            ['nome' => 'Filial Norte S.A.', 'cnpj' => '22.222.222/0001-22'],
            ['nome' => 'Filial Sul Ltda', 'cnpj' => '33.333.333/0001-33'],
            ['nome' => 'Distribuidora Central', 'cnpj' => '44.444.444/0001-44'],
        ];

        foreach ($empresasFixas as $empresaData) {
            // Cria ou busca a pessoa jurídica
            $pessoa = Pessoa::query()->firstOrCreate(
                ['cpf_cnpj' => $empresaData['cnpj']],
                [
                    'uuid' => $empresaData['pessoa_uuid'] ?? Str::uuid(),
                    'pf_pj' => 'PJ',
                    'nome' => $empresaData['nome'],
                    'cliente' => false,
                    'fornecedor' => false,
                    'empresa' => true,
                    'ativo' => true,
                ]
            );

            if (!$pessoa->empresa) {
                $pessoa->update(['empresa' => true]);
            }

            // Cria a empresa vinculada
            Empresa::query()->firstOrCreate(
                ['pessoa_uuid' => $pessoa->uuid],
                [
                    'uuid' => $empresaData['empresa_uuid'] ?? Str::uuid(),
                    'ativo' => true,
                ]
            );
        }

        // Cria mais empresas a partir de pessoas PJ existentes que ainda não são empresas
        $pessoasPjSemEmpresa = Pessoa::query()
            ->where('pf_pj', 'PJ')
            ->whereDoesntHave('pessoaEmpresa')
            ->limit(10)
            ->get();

        foreach ($pessoasPjSemEmpresa as $pessoa) {
            if (!$pessoa->empresa) {
                $pessoa->update(['empresa' => true]);
            }

            Empresa::query()->firstOrCreate(
                ['pessoa_uuid' => $pessoa->uuid],
                [
                    'uuid' => Str::uuid(),
                    'ativo' => true,
                ]
            );
        }
    }
}
