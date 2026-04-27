<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GrupoEmpresarialCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('crm.grupo_empresarial')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'G1', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'G2', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'G3', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/crm/grupos-empresariais');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_grupo_empresarial(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.grupo_empresarial')->insert([
            'uuid' => $uuid,
            'nome' => 'Grupo X',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/crm/grupos-empresariais/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'Grupo X']);
    }

    public function test_store_creates_grupo_empresarial(): void
    {
        $payload = ['nome' => 'Novo Grupo', 'ativo' => true];

        $response = $this->postJson('/api/crm/grupos-empresariais', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.grupo_empresarial', ['nome' => 'NOVO GRUPO']);
    }

    public function test_update_updates_grupo_empresarial(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.grupo_empresarial')->insert([
            'uuid' => $uuid,
            'nome' => 'Antigo',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['nome' => 'Atualizado', 'ativo' => false];

        $response = $this->putJson("/api/crm/grupos-empresariais/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('crm.grupo_empresarial', ['nome' => 'ATUALIZADO']);
    }

    public function test_destroy_soft_deletes_grupo_empresarial(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.grupo_empresarial')->insert([
            'uuid' => $uuid,
            'nome' => 'Para Remover',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/crm/grupos-empresariais/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('crm.grupo_empresarial', ['uuid' => $uuid]);
    }

    public function test_store_allows_reusing_nome_after_soft_delete(): void
    {
        $payload = ['nome' => 'Grupo Reutilizavel', 'ativo' => true];

        $first = $this->postJson('/api/crm/grupos-empresariais', $payload);

        $first->assertStatus(201);

        $uuid = (string) $first->json('uuid');

        $this->deleteJson("/api/crm/grupos-empresariais/{$uuid}")
            ->assertStatus(204);

        $second = $this->postJson('/api/crm/grupos-empresariais', $payload);

        $second->assertStatus(201);
    }
}
