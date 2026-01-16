<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegiaoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('pessoa.regiao')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'Norte', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'Sul', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'Sudeste', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/pessoas/regioes');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_regiao(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.regiao')->insert([
            'uuid' => $uuid,
            'nome' => 'Centro-Oeste',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/pessoas/regioes/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'Centro-Oeste']);
    }

    public function test_store_creates_regiao(): void
    {
        $payload = ['nome' => 'Nordeste', 'ativo' => true];

        $response = $this->postJson('/api/pessoas/regioes', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.regiao', ['nome' => 'Nordeste']);
    }

    public function test_update_updates_regiao(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.regiao')->insert([
            'uuid' => $uuid,
            'nome' => 'Região Antiga',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['nome' => 'Região Atualizada', 'ativo' => false];

        $response = $this->putJson("/api/pessoas/regioes/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('pessoa.regiao', ['nome' => 'Região Atualizada']);
    }

    public function test_destroy_soft_deletes_regiao(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.regiao')->insert([
            'uuid' => $uuid,
            'nome' => 'Região Para Remover',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/pessoas/regioes/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('pessoa.regiao', ['uuid' => $uuid]);
    }

    public function test_index_search_by_nome(): void
    {
        $now = now();

        DB::table('pessoa.regiao')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'Norte', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'Nordeste', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'Sul', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/pessoas/regioes?q=Nor');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }
}
