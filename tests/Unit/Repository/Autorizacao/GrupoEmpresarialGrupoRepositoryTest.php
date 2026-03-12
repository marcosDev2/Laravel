<?php

namespace Tests\Unit\Repository\Autorizacao;

use App\Repositories\Autorizacao\GrupoEmpresarialGrupoRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class GrupoEmpresarialGrupoRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_empresa_options_by_tipo_uses_coluna_validacao(): void
    {
        $tipoUuid = (string) Str::uuid();
        $empresaValidaUuid = (string) Str::uuid();
        $empresaInvalidaUuid = (string) Str::uuid();
        $pessoaFisicaUuid = (string) Str::uuid();
        $empresaInativaUuid = (string) Str::uuid();
        $now = now();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
            'uuid' => $tipoUuid,
            'tipo' => 'cliente_premium',
            'descricao' => 'Cliente premium',
            'coluna_validacao' => 'cliente',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.pessoa')->insert([
            [
                'uuid' => $empresaValidaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'EMPRESA CLIENTE',
                'cpf_cnpj' => '11111111111111',
                'cliente' => true,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $empresaInvalidaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'EMPRESA SEM TIPO',
                'cpf_cnpj' => '22222222222222',
                'cliente' => false,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $pessoaFisicaUuid,
                'pf_pj' => 'PF',
                'nome' => 'PESSOA FISICA CLIENTE',
                'cpf_cnpj' => '33333333333',
                'cliente' => true,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $empresaInativaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'EMPRESA INATIVA',
                'cpf_cnpj' => '44444444444444',
                'cliente' => true,
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $repository = app(GrupoEmpresarialGrupoRepository::class);
        $empresas = $repository->listEmpresaOptionsByTipo($tipoUuid);

        $this->assertCount(1, $empresas);
        $this->assertSame($empresaValidaUuid, $empresas[0]['uuid']);
    }

    public function test_list_empresa_options_by_tipo_allows_current_inactive_tipo_when_editing_group(): void
    {
        $tipoUuid = (string) Str::uuid();
        $grupoUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $now = now();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
            'uuid' => $tipoUuid,
            'tipo' => 'fornecedor_controlado',
            'descricao' => 'Fornecedor controlado',
            'coluna_validacao' => 'fornecedor',
            'ativo' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $grupoUuid,
            'nome' => 'GRUPO FORNECEDORES',
            'tipo_pessoa_permitido_uuid' => $tipoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.pessoa')->insert([
            'uuid' => $empresaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'FORNECEDOR ATIVO',
            'cpf_cnpj' => '55555555555555',
            'fornecedor' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $repository = app(GrupoEmpresarialGrupoRepository::class);

        $this->assertSame([], $repository->listEmpresaOptionsByTipo($tipoUuid));

        $empresas = $repository->listEmpresaOptionsByTipo($tipoUuid, grupoUuid: $grupoUuid);

        $this->assertCount(1, $empresas);
        $this->assertSame($empresaUuid, $empresas[0]['uuid']);
    }
}
