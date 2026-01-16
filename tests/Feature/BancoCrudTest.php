<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BancoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('pessoa.banco')->insert([
            ['uuid' => Str::uuid(), 'codigo' => '001', 'nome' => 'Banco do Brasil', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'codigo' => '104', 'nome' => 'Caixa Econômica', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'codigo' => '237', 'nome' => 'Bradesco', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/pessoas/bancos');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_banco(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.banco')->insert([
            'uuid' => $uuid,
            'codigo' => '341',
            'nome' => 'Itaú',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/pessoas/bancos/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'Itaú']);
    }

    public function test_store_creates_banco(): void
    {
        $payload = ['codigo' => '756', 'nome' => 'Sicoob', 'ativo' => true];

        $response = $this->postJson('/api/pessoas/bancos', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.banco', ['nome' => 'Sicoob', 'codigo' => '756']);
    }

    public function test_update_updates_banco(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.banco')->insert([
            'uuid' => $uuid,
            'codigo' => '033',
            'nome' => 'Santander Antigo',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['codigo' => '033', 'nome' => 'Santander Brasil', 'ativo' => false];

        $response = $this->putJson("/api/pessoas/bancos/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('pessoa.banco', ['nome' => 'Santander Brasil']);
    }

    public function test_destroy_soft_deletes_banco(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.banco')->insert([
            'uuid' => $uuid,
            'codigo' => '999',
            'nome' => 'Banco Para Remover',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/pessoas/bancos/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('pessoa.banco', ['uuid' => $uuid]);
    }

    public function test_store_fails_with_duplicate_codigo(): void
    {
        $now = now();

        DB::table('pessoa.banco')->insert([
            'uuid' => Str::uuid(),
            'codigo' => '001',
            'nome' => 'Banco do Brasil',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['codigo' => '001', 'nome' => 'Outro Banco', 'ativo' => true];

        $response = $this->postJson('/api/pessoas/bancos', $payload);

        $response->assertStatus(422);
    }

    public function test_index_search_by_nome(): void
    {
        $now = now();

        DB::table('pessoa.banco')->insert([
            ['uuid' => Str::uuid(), 'codigo' => '001', 'nome' => 'Banco do Brasil', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'codigo' => '104', 'nome' => 'Caixa Econômica', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/pessoas/bancos?q=Brasil');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['nome' => 'Banco do Brasil']);
    }
}
