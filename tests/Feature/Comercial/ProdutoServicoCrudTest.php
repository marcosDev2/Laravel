<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProdutoServicoCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_index_returns_paginated_list(): void
    {
        $empresaPessoaUuidA = $this->createEmpresa();
        $empresaPessoaUuidB = $this->createEmpresa();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CIOT',
                'codigo' => 'CIOT',
                'ativo' => true,
                'empresa_uuid' => $empresaPessoaUuidA,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'FRETE DIGITAL',
                'codigo' => 'FRETE',
                'ativo' => false,
                'empresa_uuid' => $empresaPessoaUuidB,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/produto-servicos');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonCount(2, 'data')
            ->assertJsonMissingPath('data.0.created_at')
            ->assertJsonMissingPath('data.0.updated_at')
            ->assertJsonMissingPath('data.0.deleted_at');
    }

    public function test_index_filters_by_nome_empresa_uuid_and_ativo(): void
    {
        $empresaPessoaUuidA = $this->createEmpresa();
        $empresaPessoaUuidB = $this->createEmpresa();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CIOT',
                'codigo' => 'CIOT',
                'ativo' => true,
                'empresa_uuid' => $empresaPessoaUuidA,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'FRETE DIGITAL',
                'codigo' => 'FRETE',
                'ativo' => true,
                'empresa_uuid' => $empresaPessoaUuidB,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CIOT ANTIGO',
                'codigo' => 'CIOT_ANTIGO',
                'ativo' => false,
                'empresa_uuid' => $empresaPessoaUuidA,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson(sprintf(
            '/api/comercial/tabela-de-apoio/produto-servicos?nome=ciot&empresa_uuid=%s&ativo=1',
            $empresaPessoaUuidA
        ));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'CIOT');
    }

    public function test_show_returns_produto_servico(): void
    {
        $empresaPessoaUuid = $this->createEmpresa();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'DOCUMENTO DE FRETE',
            'codigo' => 'FRETE',
            'ativo' => true,
            'empresa_uuid' => $empresaPessoaUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/comercial/tabela-de-apoio/produto-servicos/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', 'DOCUMENTO DE FRETE')
            ->assertJsonPath('data.codigo', 'FRETE')
            ->assertJsonMissingPath('data.created_at')
            ->assertJsonMissingPath('data.updated_at')
            ->assertJsonMissingPath('data.deleted_at');
    }

    public function test_show_returns_404_for_nonexistent_produto_servico(): void
    {
        $response = $this->getJson('/api/comercial/tabela-de-apoio/produto-servicos/'.Str::uuid());

        $response->assertNotFound();
    }

    public function test_store_creates_produto_servico_with_implicit_ativo_true(): void
    {
        $empresaPessoaUuid = $this->createEmpresa();

        $response = $this->postJson('/api/comercial/tabela-de-apoio/produto-servicos', [
            'nome' => '  Novo Produto  ',
            'codigo' => 'novo_produto',
            'empresa_uuid' => $empresaPessoaUuid,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'NOVO PRODUTO')
            ->assertJsonPath('data.codigo', 'NOVO_PRODUTO')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.empresa_uuid', $empresaPessoaUuid);

        $this->assertDatabaseHas('comercial.produto_servicos', [
            'nome' => 'NOVO PRODUTO',
            'codigo' => 'NOVO_PRODUTO',
            'ativo' => true,
            'empresa_uuid' => $empresaPessoaUuid,
        ]);
    }

    public function test_store_returns_422_for_invalid_empresa_uuid(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/produto-servicos', [
            'nome' => 'Produto Inválido',
            'codigo' => 'PRODUTO_INVALIDO',
            'empresa_uuid' => (string) Str::uuid(),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['empresa_uuid']);
    }

    public function test_store_returns_422_for_duplicate_nome_globally(): void
    {
        $empresaPessoaUuidA = $this->createEmpresa();
        $empresaPessoaUuidB = $this->createEmpresa();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => (string) Str::uuid(),
            'nome' => 'CIOT',
            'codigo' => 'CIOT',
            'ativo' => true,
            'empresa_uuid' => $empresaPessoaUuidA,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->postJson('/api/comercial/tabela-de-apoio/produto-servicos', [
            'nome' => 'ciot',
            'codigo' => 'CIOT',
            'empresa_uuid' => $empresaPessoaUuidB,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Já existe um produto/serviço com este nome.');
    }

    public function test_update_updates_produto_servico(): void
    {
        $empresaPessoaUuidA = $this->createEmpresa();
        $empresaPessoaUuidB = $this->createEmpresa();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'PRODUTO ANTIGO',
            'codigo' => 'PRODUTO_ANTIGO',
            'ativo' => true,
            'empresa_uuid' => $empresaPessoaUuidA,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->putJson("/api/comercial/tabela-de-apoio/produto-servicos/{$uuid}", [
            'nome' => '  Produto Atualizado  ',
            'codigo' => 'produto_atualizado',
            'ativo' => false,
            'empresa_uuid' => $empresaPessoaUuidB,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'PRODUTO ATUALIZADO')
            ->assertJsonPath('data.codigo', 'PRODUTO_ATUALIZADO')
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.empresa_uuid', $empresaPessoaUuidB);

        $this->assertDatabaseHas('comercial.produto_servicos', [
            'uuid' => $uuid,
            'nome' => 'PRODUTO ATUALIZADO',
            'codigo' => 'PRODUTO_ATUALIZADO',
            'ativo' => false,
            'empresa_uuid' => $empresaPessoaUuidB,
        ]);
    }

    public function test_destroy_soft_deletes_produto_servico(): void
    {
        $empresaPessoaUuid = $this->createEmpresa();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'PRODUTO REMOVIVEL',
            'codigo' => 'PRODUTO_REMOVIVEL',
            'ativo' => true,
            'empresa_uuid' => $empresaPessoaUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/comercial/tabela-de-apoio/produto-servicos/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.produto_servicos', ['uuid' => $uuid]);
    }

    private function createEmpresa(): string
    {
        self::$sequence++;

        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $documento = str_pad((string) (10000000000000 + self::$sequence), 14, '0', STR_PAD_LEFT);
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $documento,
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA TESTE '.self::$sequence,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'grupo_empresarial_uuid' => null,
            'classificacao_uuid' => null,
            'regiao_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.empresa')->insert([
            'pessoa_uuid' => $pessoaUuid,
            'uuid' => $empresaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $pessoaUuid;
    }
}
