<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProdutoServicoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list_with_categoria_produto_servicos_object(): void
    {
        $categoriaUuidA = $this->createCategoriaProdutoServico('SERVICOS DIGITAIS');
        $categoriaUuidB = $this->createCategoriaProdutoServico('DOCUMENTOS');
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CIOT',
                'codigo' => 'CIOT',
                'ativo' => true,
                'categoria_produto_servicos_uuid' => $categoriaUuidA,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'FRETE DIGITAL',
                'codigo' => 'FRETE',
                'ativo' => false,
                'categoria_produto_servicos_uuid' => $categoriaUuidB,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/produto-servicos');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.categoria_produto_servicos.uuid', $categoriaUuidA)
            ->assertJsonPath('data.0.categoria_produto_servicos.nome', 'SERVICOS DIGITAIS')
            ->assertJsonMissingPath('data.0.created_at')
            ->assertJsonMissingPath('data.0.updated_at')
            ->assertJsonMissingPath('data.0.deleted_at')
            ->assertJsonMissingPath('data.0.empresa_uuid')
            ->assertJsonMissingPath('data.0.categoria_produto_servicos_uuid');
    }

    public function test_index_filters_by_nome_ativo_and_categoria_produto_servicos_uuid(): void
    {
        $categoriaUuidA = $this->createCategoriaProdutoServico('SERVICOS DIGITAIS');
        $categoriaUuidB = $this->createCategoriaProdutoServico('DOCUMENTOS');
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CIOT',
                'codigo' => 'CIOT',
                'ativo' => true,
                'categoria_produto_servicos_uuid' => $categoriaUuidA,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'FRETE DIGITAL',
                'codigo' => 'FRETE',
                'ativo' => true,
                'categoria_produto_servicos_uuid' => $categoriaUuidB,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CIOT ANTIGO',
                'codigo' => 'CIOT_ANTIGO',
                'ativo' => false,
                'categoria_produto_servicos_uuid' => $categoriaUuidA,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson(sprintf(
            '/api/comercial/produto-servicos?nome=ciot&ativo=1&categoria_produto_servicos_uuid=%s',
            $categoriaUuidA
        ));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'CIOT')
            ->assertJsonPath('data.0.categoria_produto_servicos.uuid', $categoriaUuidA)
            ->assertJsonMissingPath('data.0.empresa_uuid');
    }

    public function test_show_returns_produto_servico_with_categoria_produto_servicos(): void
    {
        $categoriaUuid = $this->createCategoriaProdutoServico('DOCUMENTOS');
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'DOCUMENTO DE FRETE',
            'codigo' => 'FRETE',
            'ativo' => true,
            'categoria_produto_servicos_uuid' => $categoriaUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/comercial/produto-servicos/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', 'DOCUMENTO DE FRETE')
            ->assertJsonPath('data.codigo', 'FRETE')
            ->assertJsonPath('data.categoria_produto_servicos.uuid', $categoriaUuid)
            ->assertJsonPath('data.categoria_produto_servicos.nome', 'DOCUMENTOS')
            ->assertJsonMissingPath('data.created_at')
            ->assertJsonMissingPath('data.updated_at')
            ->assertJsonMissingPath('data.deleted_at')
            ->assertJsonMissingPath('data.empresa_uuid')
            ->assertJsonMissingPath('data.categoria_produto_servicos_uuid');
    }

    public function test_show_returns_404_for_nonexistent_produto_servico(): void
    {
        $response = $this->getJson('/api/comercial/produto-servicos/'.Str::uuid());

        $response->assertNotFound();
    }

    public function test_store_creates_produto_servico_with_categoria_and_implicit_ativo_true(): void
    {
        $categoriaUuid = $this->createCategoriaProdutoServico('SERVICOS DIGITAIS');

        $response = $this->postJson('/api/comercial/produto-servicos', [
            'nome' => '  Novo Produto  ',
            'codigo' => 'novo_produto',
            'categoria_produto_servicos_uuid' => $categoriaUuid,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'NOVO PRODUTO')
            ->assertJsonPath('data.codigo', 'NOVO_PRODUTO')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.categoria_produto_servicos.uuid', $categoriaUuid)
            ->assertJsonPath('data.categoria_produto_servicos.nome', 'SERVICOS DIGITAIS')
            ->assertJsonMissingPath('data.empresa_uuid')
            ->assertJsonMissingPath('data.categoria_produto_servicos_uuid');

        $this->assertDatabaseHas('comercial.produto_servicos', [
            'nome' => 'NOVO PRODUTO',
            'codigo' => 'NOVO_PRODUTO',
            'ativo' => true,
            'categoria_produto_servicos_uuid' => $categoriaUuid,
        ]);
    }

    public function test_store_creates_produto_servico_without_codigo(): void
    {
        $categoriaUuid = $this->createCategoriaProdutoServico('SERVICOS DIGITAIS');

        $response = $this->postJson('/api/comercial/produto-servicos', [
            'nome' => 'Produto Sem Codigo',
            'categoria_produto_servicos_uuid' => $categoriaUuid,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'PRODUTO SEM CODIGO')
            ->assertJsonPath('data.codigo', null)
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.categoria_produto_servicos.uuid', $categoriaUuid);

        $this->assertDatabaseHas('comercial.produto_servicos', [
            'nome' => 'PRODUTO SEM CODIGO',
            'codigo' => null,
            'ativo' => true,
            'categoria_produto_servicos_uuid' => $categoriaUuid,
        ]);
    }

    public function test_store_returns_422_when_categoria_produto_servicos_uuid_is_missing(): void
    {
        $response = $this->postJson('/api/comercial/produto-servicos', [
            'nome' => 'Produto Sem Categoria',
            'codigo' => 'SEM_CATEGORIA',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['categoria_produto_servicos_uuid']);
    }

    public function test_store_returns_422_for_nonexistent_categoria_produto_servicos_uuid(): void
    {
        $response = $this->postJson('/api/comercial/produto-servicos', [
            'nome' => 'Produto Invalido',
            'codigo' => 'PRODUTO_INVALIDO',
            'categoria_produto_servicos_uuid' => (string) Str::uuid(),
        ]);

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'A categoria de produto/servico informada nao foi encontrada ou esta inativa.'
            );
    }

    public function test_store_returns_422_for_inactive_categoria_produto_servicos_uuid(): void
    {
        $categoriaUuid = $this->createCategoriaProdutoServico('SERVICOS INATIVOS', false);

        $response = $this->postJson('/api/comercial/produto-servicos', [
            'nome' => 'Produto Invalido',
            'codigo' => 'PRODUTO_INVALIDO',
            'categoria_produto_servicos_uuid' => $categoriaUuid,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath(
                'message',
                'A categoria de produto/servico informada nao foi encontrada ou esta inativa.'
            );
    }

    public function test_store_returns_422_for_duplicate_nome_globally(): void
    {
        $categoriaUuidA = $this->createCategoriaProdutoServico('SERVICOS DIGITAIS');
        $categoriaUuidB = $this->createCategoriaProdutoServico('DOCUMENTOS');
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => (string) Str::uuid(),
            'nome' => 'CIOT',
            'codigo' => 'CIOT',
            'ativo' => true,
            'categoria_produto_servicos_uuid' => $categoriaUuidA,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->postJson('/api/comercial/produto-servicos', [
            'nome' => 'ciot',
            'codigo' => 'CIOT',
            'categoria_produto_servicos_uuid' => $categoriaUuidB,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Já existe um produto/serviço com este nome.');
    }

    public function test_update_updates_produto_servico_and_changes_categoria(): void
    {
        $categoriaUuidA = $this->createCategoriaProdutoServico('SERVICOS DIGITAIS');
        $categoriaUuidB = $this->createCategoriaProdutoServico('DOCUMENTOS');
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'PRODUTO ANTIGO',
            'codigo' => 'PRODUTO_ANTIGO',
            'ativo' => true,
            'categoria_produto_servicos_uuid' => $categoriaUuidA,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->putJson("/api/comercial/produto-servicos/{$uuid}", [
            'nome' => '  Produto Atualizado  ',
            'codigo' => 'produto_atualizado',
            'ativo' => false,
            'categoria_produto_servicos_uuid' => $categoriaUuidB,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'PRODUTO ATUALIZADO')
            ->assertJsonPath('data.codigo', 'PRODUTO_ATUALIZADO')
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.categoria_produto_servicos.uuid', $categoriaUuidB)
            ->assertJsonPath('data.categoria_produto_servicos.nome', 'DOCUMENTOS')
            ->assertJsonMissingPath('data.empresa_uuid')
            ->assertJsonMissingPath('data.categoria_produto_servicos_uuid');

        $this->assertDatabaseHas('comercial.produto_servicos', [
            'uuid' => $uuid,
            'nome' => 'PRODUTO ATUALIZADO',
            'codigo' => 'PRODUTO_ATUALIZADO',
            'ativo' => false,
            'categoria_produto_servicos_uuid' => $categoriaUuidB,
        ]);
    }

    public function test_update_allows_omitting_codigo_and_preserves_current_value(): void
    {
        $categoriaUuidA = $this->createCategoriaProdutoServico('SERVICOS DIGITAIS');
        $categoriaUuidB = $this->createCategoriaProdutoServico('DOCUMENTOS');
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'PRODUTO BASE',
            'codigo' => 'CODIGO_BASE',
            'ativo' => true,
            'categoria_produto_servicos_uuid' => $categoriaUuidA,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->putJson("/api/comercial/produto-servicos/{$uuid}", [
            'nome' => 'Produto Sem Codigo No Update',
            'ativo' => false,
            'categoria_produto_servicos_uuid' => $categoriaUuidB,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'PRODUTO SEM CODIGO NO UPDATE')
            ->assertJsonPath('data.codigo', 'CODIGO_BASE')
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.categoria_produto_servicos.uuid', $categoriaUuidB);

        $this->assertDatabaseHas('comercial.produto_servicos', [
            'uuid' => $uuid,
            'nome' => 'PRODUTO SEM CODIGO NO UPDATE',
            'codigo' => 'CODIGO_BASE',
            'ativo' => false,
            'categoria_produto_servicos_uuid' => $categoriaUuidB,
        ]);
    }

    public function test_destroy_soft_deletes_produto_servico(): void
    {
        $categoriaUuid = $this->createCategoriaProdutoServico('SERVICOS DIGITAIS');
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'PRODUTO REMOVIVEL',
            'codigo' => 'PRODUTO_REMOVIVEL',
            'ativo' => true,
            'categoria_produto_servicos_uuid' => $categoriaUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/comercial/produto-servicos/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.produto_servicos', ['uuid' => $uuid]);
    }

    private function createCategoriaProdutoServico(string $nome, bool $ativo = true): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.categoria_produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'ativo' => $ativo,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }
}
