<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CategoriaProdutoServicoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('comercial.categoria_produto_servicos')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'SERVICOS DIGITAIS',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'DOCUMENTOS',
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/categoria-produto-servicos');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonCount(2, 'data')
            ->assertJsonMissingPath('data.0.created_at')
            ->assertJsonMissingPath('data.0.updated_at')
            ->assertJsonMissingPath('data.0.deleted_at');
    }

    public function test_index_filters_by_nome_and_ativo(): void
    {
        $now = now();

        DB::table('comercial.categoria_produto_servicos')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'SERVICOS DIGITAIS',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'SERVICOS LEGADOS',
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'DOCUMENTOS',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/categoria-produto-servicos?nome=servicos&ativo=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'SERVICOS DIGITAIS');
    }

    public function test_show_returns_categoria_produto_servico(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.categoria_produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'MARKETING',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/comercial/categoria-produto-servicos/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', 'MARKETING')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonMissingPath('data.created_at')
            ->assertJsonMissingPath('data.updated_at')
            ->assertJsonMissingPath('data.deleted_at');
    }

    public function test_show_returns_404_for_nonexistent_categoria_produto_servico(): void
    {
        $response = $this->getJson('/api/comercial/categoria-produto-servicos/'.Str::uuid());

        $response->assertNotFound();
    }

    public function test_store_creates_categoria_produto_servico_with_implicit_ativo_true(): void
    {
        $response = $this->postJson('/api/comercial/categoria-produto-servicos', [
            'nome' => '  Servicos Digitais  ',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'SERVICOS DIGITAIS')
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('comercial.categoria_produto_servicos', [
            'nome' => 'SERVICOS DIGITAIS',
            'ativo' => true,
        ]);
    }

    public function test_store_returns_422_for_duplicate_nome_globally(): void
    {
        $now = now();

        DB::table('comercial.categoria_produto_servicos')->insert([
            'uuid' => (string) Str::uuid(),
            'nome' => 'SERVICOS DIGITAIS',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->postJson('/api/comercial/categoria-produto-servicos', [
            'nome' => 'servicos digitais',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe uma categoria de produto/servico com este nome.');
    }

    public function test_update_updates_categoria_produto_servico(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.categoria_produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'ANTIGA',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->putJson("/api/comercial/categoria-produto-servicos/{$uuid}", [
            'nome' => '  Nova Categoria  ',
            'ativo' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'NOVA CATEGORIA')
            ->assertJsonPath('data.ativo', false);

        $this->assertDatabaseHas('comercial.categoria_produto_servicos', [
            'uuid' => $uuid,
            'nome' => 'NOVA CATEGORIA',
            'ativo' => false,
        ]);
    }

    public function test_destroy_soft_deletes_categoria_produto_servico(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.categoria_produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'REMOVIVEL',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/comercial/categoria-produto-servicos/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.categoria_produto_servicos', ['uuid' => $uuid]);
    }
}
