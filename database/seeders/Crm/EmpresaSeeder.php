<?php

namespace Database\Seeders\Crm;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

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

            $empresa = Empresa::withTrashed()
                ->where('pessoa_uuid', $pessoa->uuid)
                ->first();

            if (!$empresa) {
                Empresa::query()->create([
                    'uuid' => $empresaData['empresa_uuid'] ?? Str::uuid(),
                    'pessoa_uuid' => $pessoa->uuid,
                    'ativo' => (bool) $pessoa->ativo,
                ]);
            } else {
                if ($empresa->trashed()) {
                    $empresa->restore();
                }

                $empresa->update([
                    'ativo' => (bool) $pessoa->ativo,
                ]);
            }
        }

        // Garante consistência: toda pessoa PJ deve ser marcada como empresa e ter crm.empresa.
        $pessoasPj = Pessoa::query()
            ->where('pf_pj', 'PJ')
            ->get();

        foreach ($pessoasPj as $pessoa) {
            if (!$pessoa->empresa) {
                $pessoa->update(['empresa' => true]);
            }

            $empresa = Empresa::withTrashed()
                ->where('pessoa_uuid', $pessoa->uuid)
                ->first();

            if (!$empresa) {
                Empresa::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'pessoa_uuid' => $pessoa->uuid,
                    'ativo' => (bool) $pessoa->ativo,
                ]);

                continue;
            }

            if ($empresa->trashed()) {
                $empresa->restore();
            }

            $empresa->update([
                'ativo' => (bool) $pessoa->ativo,
            ]);
        }
    }
}
