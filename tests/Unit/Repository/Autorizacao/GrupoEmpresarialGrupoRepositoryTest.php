<?php

namespace Tests\Unit\Repository\Autorizacao;

use App\Repositories\Autorizacao\GrupoEmpresarialGrupoRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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

    public function test_list_empresa_options_by_tipo_empresa_requires_active_empresa_specialization(): void
    {
        $tipoUuid = (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'empresa')
            ->value('uuid');
        $empresaComEspecializacaoAtivaUuid = (string) Str::uuid();
        $empresaSemEspecializacaoUuid = (string) Str::uuid();
        $empresaComEspecializacaoInativaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            [
                'uuid' => $empresaComEspecializacaoAtivaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'EMPRESA COM ESPECIALIZACAO ATIVA',
                'cpf_cnpj' => '70000000000001',
                'empresa' => true,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $empresaSemEspecializacaoUuid,
                'pf_pj' => 'PJ',
                'nome' => 'EMPRESA SEM ESPECIALIZACAO',
                'cpf_cnpj' => '70000000000002',
                'empresa' => true,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $empresaComEspecializacaoInativaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'EMPRESA COM ESPECIALIZACAO INATIVA',
                'cpf_cnpj' => '70000000000003',
                'empresa' => true,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('crm.empresa')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $empresaComEspecializacaoAtivaUuid,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $empresaComEspecializacaoInativaUuid,
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $repository = app(GrupoEmpresarialGrupoRepository::class);
        $empresas = $repository->listEmpresaOptionsByTipo($tipoUuid);

        $this->assertCount(1, $empresas);
        $this->assertSame($empresaComEspecializacaoAtivaUuid, $empresas[0]['uuid']);
    }

    public function test_list_empresa_options_by_tipo_posto_requires_active_empresa_specialization(): void
    {
        $tipoUuid = (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'posto')
            ->value('uuid');
        $postoComEspecializacaoAtivaUuid = (string) Str::uuid();
        $postoSemEspecializacaoUuid = (string) Str::uuid();
        $postoComEspecializacaoInativaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            [
                'uuid' => $postoComEspecializacaoAtivaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'POSTO COM ESPECIALIZACAO ATIVA',
                'cpf_cnpj' => '70000000000011',
                'posto' => true,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $postoSemEspecializacaoUuid,
                'pf_pj' => 'PJ',
                'nome' => 'POSTO SEM ESPECIALIZACAO',
                'cpf_cnpj' => '70000000000012',
                'posto' => true,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $postoComEspecializacaoInativaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'POSTO COM ESPECIALIZACAO INATIVA',
                'cpf_cnpj' => '70000000000013',
                'posto' => true,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('crm.empresa')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $postoComEspecializacaoAtivaUuid,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $postoComEspecializacaoInativaUuid,
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $repository = app(GrupoEmpresarialGrupoRepository::class);
        $empresas = $repository->listEmpresaOptionsByTipo($tipoUuid);

        $this->assertCount(1, $empresas);
        $this->assertSame($postoComEspecializacaoAtivaUuid, $empresas[0]['uuid']);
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

    public function test_list_empresa_options_by_tipo_keeps_pessoa_visible_even_when_it_is_in_another_group(): void
    {
        $tipoUuid = (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('coluna_validacao', 'empresa')
            ->value('uuid');
        $grupoUuid = (string) Str::uuid();
        $outroGrupoUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $now = now();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            [
                'uuid' => $grupoUuid,
                'nome' => 'GRUPO A',
                'tipo_pessoa_permitido_uuid' => $tipoUuid,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $outroGrupoUuid,
                'nome' => 'GRUPO B',
                'tipo_pessoa_permitido_uuid' => $tipoUuid,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('crm.pessoa')->insert([
            'uuid' => $empresaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA COMPARTILHADA',
            'cpf_cnpj' => '66666666666666',
            'empresa' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('autorizacao.grupo_empresarial')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $empresaUuid,
            'grupo_empresarial_uuid' => $outroGrupoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.empresa')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $empresaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $repository = app(GrupoEmpresarialGrupoRepository::class);
        $empresas = $repository->listEmpresaOptionsByTipo($tipoUuid, grupoUuid: $grupoUuid);

        $this->assertCount(1, $empresas);
        $this->assertSame($empresaUuid, $empresas[0]['uuid']);
    }

    public function test_find_by_id_with_empresas_returns_helpful_message_when_receiving_tipo_uuid(): void
    {
        $tipoUuid = (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('coluna_validacao', 'transportadora')
            ->value('uuid');

        $repository = app(GrupoEmpresarialGrupoRepository::class);

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage(
            'O UUID informado pertence a um tipo de pessoa permitido. Esta rota espera o UUID do grupo empresarial.'
        );

        $repository->findByIdWithEmpresas($tipoUuid);
    }
}
