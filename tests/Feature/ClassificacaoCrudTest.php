<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClassificacaoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('pessoa.classificacao')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'C1', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'C2', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'C3', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/pessoas/classificacoes');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_classificacao(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.classificacao')->insert([
            'uuid' => $uuid,
            'nome' => 'Classificação X',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/pessoas/classificacoes/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'Classificação X']);
    }

    public function test_store_creates_classificacao(): void
    {
        $payload = ['nome' => 'Nova Classificacao', 'ativo' => true];

        $response = $this->postJson('/api/pessoas/classificacoes', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.classificacao', ['nome' => 'Nova Classificacao']);
    }

    public function test_update_updates_classificacao(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.classificacao')->insert([
            'uuid' => $uuid,
            'nome' => 'Antiga',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['nome' => 'Atualizada', 'ativo' => false];

        $response = $this->putJson("/api/pessoas/classificacoes/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('pessoa.classificacao', ['nome' => 'Atualizada']);
    }

    public function test_destroy_soft_deletes_classificacao(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.classificacao')->insert([
            'uuid' => $uuid,
            'nome' => 'Para Remover',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/pessoas/classificacoes/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('pessoa.classificacao', ['uuid' => $uuid]);
    }
}
