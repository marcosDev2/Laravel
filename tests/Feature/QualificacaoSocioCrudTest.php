<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QualificacaoSocioCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('pessoa.qualificacao_socio')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'Q1', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'Q2', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'Q3', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/pessoas/qualificacao-socios');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_qualificacao_socio(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.qualificacao_socio')->insert([
            'uuid' => $uuid,
            'nome' => 'Qualificacao X',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/pessoas/qualificacao-socios/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'Qualificacao X']);
    }

    public function test_store_creates_qualificacao_socio(): void
    {
        $payload = ['nome' => 'Nova Qualificacao', 'ativo' => true];

        $response = $this->postJson('/api/pessoas/qualificacao-socios', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.qualificacao_socio', ['nome' => 'Nova Qualificacao']);
    }

    public function test_update_updates_qualificacao_socio(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.qualificacao_socio')->insert([
            'uuid' => $uuid,
            'nome' => 'Antiga',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['nome' => 'Atualizada', 'ativo' => false];

        $response = $this->putJson("/api/pessoas/qualificacao-socios/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('pessoa.qualificacao_socio', ['nome' => 'Atualizada']);
    }

    public function test_destroy_soft_deletes_qualificacao_socio(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.qualificacao_socio')->insert([
            'uuid' => $uuid,
            'nome' => 'Para Remover',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/pessoas/qualificacao-socios/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('pessoa.qualificacao_socio', ['uuid' => $uuid]);
    }
}
