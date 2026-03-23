<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CanalOrigemCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('comercial.canal_origem')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'INDICACAO',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'SITE',
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/canais-origem');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonCount(2, 'data');
    }

    public function test_index_filters_by_nome_and_ativo(): void
    {
        $now = now();

        DB::table('comercial.canal_origem')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'INDICACAO PARCEIRO',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'INDICACAO ANTIGA',
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'SITE',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/canais-origem?nome=indicacao&ativo=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'INDICACAO PARCEIRO');
    }

    public function test_show_returns_canal_origem(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.canal_origem')->insert([
            'uuid' => $uuid,
            'nome' => 'MARKETING',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/comercial/tabela-de-apoio/canais-origem/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', 'MARKETING');
    }

    public function test_show_returns_404_for_nonexistent_canal_origem(): void
    {
        $response = $this->getJson('/api/comercial/tabela-de-apoio/canais-origem/' . Str::uuid());

        $response->assertNotFound();
    }

    public function test_store_creates_canal_origem_with_implicit_ativo_true(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/canais-origem', [
            'nome' => '  Indicacao  ',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'INDICACAO')
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('comercial.canal_origem', [
            'nome' => 'INDICACAO',
            'ativo' => true,
        ]);
    }

    public function test_store_returns_422_for_duplicate_nome_globally(): void
    {
        $now = now();

        DB::table('comercial.canal_origem')->insert([
            'uuid' => (string) Str::uuid(),
            'nome' => 'INDICACAO',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->postJson('/api/comercial/tabela-de-apoio/canais-origem', [
            'nome' => 'indicacao',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe um canal de origem com este nome.');
    }

    public function test_update_updates_canal_origem(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.canal_origem')->insert([
            'uuid' => $uuid,
            'nome' => 'ANTIGO',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->putJson("/api/comercial/tabela-de-apoio/canais-origem/{$uuid}", [
            'nome' => '  Site  ',
            'ativo' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'SITE')
            ->assertJsonPath('data.ativo', false);

        $this->assertDatabaseHas('comercial.canal_origem', [
            'uuid' => $uuid,
            'nome' => 'SITE',
            'ativo' => false,
        ]);
    }

    public function test_destroy_soft_deletes_canal_origem(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.canal_origem')->insert([
            'uuid' => $uuid,
            'nome' => 'REMOVIVEL',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/comercial/tabela-de-apoio/canais-origem/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.canal_origem', ['uuid' => $uuid]);
    }
}
