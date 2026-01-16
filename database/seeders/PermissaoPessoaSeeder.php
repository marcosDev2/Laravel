<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissaoPessoaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissoes = [
            // ============ BANCOS ============
            ['base' => 'bancos', 'metodo' => 'index', 'descricao' => 'Listar bancos'],
            ['base' => 'bancos', 'metodo' => 'show', 'descricao' => 'Visualizar banco'],
            ['base' => 'bancos', 'metodo' => 'store', 'descricao' => 'Criar banco'],
            ['base' => 'bancos', 'metodo' => 'update', 'descricao' => 'Atualizar banco'],
            ['base' => 'bancos', 'metodo' => 'destroy', 'descricao' => 'Excluir banco'],

            // ============ REGIÕES ============
            ['base' => 'regioes', 'metodo' => 'index', 'descricao' => 'Listar regiões'],
            ['base' => 'regioes', 'metodo' => 'show', 'descricao' => 'Visualizar região'],
            ['base' => 'regioes', 'metodo' => 'store', 'descricao' => 'Criar região'],
            ['base' => 'regioes', 'metodo' => 'update', 'descricao' => 'Atualizar região'],
            ['base' => 'regioes', 'metodo' => 'destroy', 'descricao' => 'Excluir região'],

            // ============ BANDEIRAS ============
            ['base' => 'bandeiras', 'metodo' => 'index', 'descricao' => 'Listar bandeiras'],
            ['base' => 'bandeiras', 'metodo' => 'show', 'descricao' => 'Visualizar bandeira'],
            ['base' => 'bandeiras', 'metodo' => 'store', 'descricao' => 'Criar bandeira'],
            ['base' => 'bandeiras', 'metodo' => 'update', 'descricao' => 'Atualizar bandeira'],
            ['base' => 'bandeiras', 'metodo' => 'destroy', 'descricao' => 'Excluir bandeira'],

            // ============ CLASSIFICAÇÕES ============
            ['base' => 'classificacoes', 'metodo' => 'index', 'descricao' => 'Listar classificações'],
            ['base' => 'classificacoes', 'metodo' => 'show', 'descricao' => 'Visualizar classificação'],
            ['base' => 'classificacoes', 'metodo' => 'store', 'descricao' => 'Criar classificação'],
            ['base' => 'classificacoes', 'metodo' => 'update', 'descricao' => 'Atualizar classificação'],
            ['base' => 'classificacoes', 'metodo' => 'destroy', 'descricao' => 'Excluir classificação'],

            // ============ REDES ============
            ['base' => 'redes', 'metodo' => 'index', 'descricao' => 'Listar redes'],
            ['base' => 'redes', 'metodo' => 'show', 'descricao' => 'Visualizar rede'],
            ['base' => 'redes', 'metodo' => 'store', 'descricao' => 'Criar rede'],
            ['base' => 'redes', 'metodo' => 'update', 'descricao' => 'Atualizar rede'],
            ['base' => 'redes', 'metodo' => 'destroy', 'descricao' => 'Excluir rede'],

            // ============ QUALIFICAÇÃO SÓCIO ============
            ['base' => 'qualificacao_socios', 'metodo' => 'index', 'descricao' => 'Listar qualificações de sócio'],
            ['base' => 'qualificacao_socios', 'metodo' => 'show', 'descricao' => 'Visualizar qualificação de sócio'],
            ['base' => 'qualificacao_socios', 'metodo' => 'store', 'descricao' => 'Criar qualificação de sócio'],
            ['base' => 'qualificacao_socios', 'metodo' => 'update', 'descricao' => 'Atualizar qualificação de sócio'],
            ['base' => 'qualificacao_socios', 'metodo' => 'destroy', 'descricao' => 'Excluir qualificação de sócio'],

            // ============ GRUPOS EMPRESARIAIS ============
            ['base' => 'grupos_empresariais', 'metodo' => 'index', 'descricao' => 'Listar grupos empresariais'],
            ['base' => 'grupos_empresariais', 'metodo' => 'show', 'descricao' => 'Visualizar grupo empresarial'],
            ['base' => 'grupos_empresariais', 'metodo' => 'store', 'descricao' => 'Criar grupo empresarial'],
            ['base' => 'grupos_empresariais', 'metodo' => 'update', 'descricao' => 'Atualizar grupo empresarial'],
            ['base' => 'grupos_empresariais', 'metodo' => 'destroy', 'descricao' => 'Excluir grupo empresarial'],

            // ============ TMS ============
            ['base' => 'tms', 'metodo' => 'index', 'descricao' => 'Listar TMS'],
            ['base' => 'tms', 'metodo' => 'show', 'descricao' => 'Visualizar TMS'],
            ['base' => 'tms', 'metodo' => 'store', 'descricao' => 'Criar TMS'],
            ['base' => 'tms', 'metodo' => 'update', 'descricao' => 'Atualizar TMS'],
            ['base' => 'tms', 'metodo' => 'destroy', 'descricao' => 'Excluir TMS'],

            // ============ EMPRESAS ============
            ['base' => 'empresas', 'metodo' => 'index', 'descricao' => 'Listar empresas'],
            ['base' => 'empresas', 'metodo' => 'show', 'descricao' => 'Visualizar empresa'],
            ['base' => 'empresas', 'metodo' => 'store', 'descricao' => 'Criar empresa'],
            ['base' => 'empresas', 'metodo' => 'update', 'descricao' => 'Atualizar empresa'],
            ['base' => 'empresas', 'metodo' => 'destroy', 'descricao' => 'Excluir empresa'],

            // ============ PESSOAS (Principal) ============
            ['base' => 'pessoas', 'metodo' => 'index', 'descricao' => 'Listar pessoas'],
            ['base' => 'pessoas', 'metodo' => 'show', 'descricao' => 'Visualizar pessoa'],
            ['base' => 'pessoas', 'metodo' => 'store', 'descricao' => 'Criar pessoa'],
            ['base' => 'pessoas', 'metodo' => 'update', 'descricao' => 'Atualizar pessoa'],
            ['base' => 'pessoas', 'metodo' => 'destroy', 'descricao' => 'Excluir pessoa'],
        ];

        foreach ($permissoes as $permissao) {
            DB::table('usuario.permissao')->updateOrInsert(
                [
                    'base' => $permissao['base'],
                    'metodo' => $permissao['metodo'],
                ],
                [
                    'descricao' => $permissao['descricao'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->command->info('✓ Permissões do módulo Pessoa criadas: ' . count($permissoes));
    }
}
