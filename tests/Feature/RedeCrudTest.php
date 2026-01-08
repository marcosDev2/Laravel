<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RedeCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('pessoa.rede')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'R1', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'R2', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'R3', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/pessoas/redes');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_rede(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.rede')->insert([
            'uuid' => $uuid,
            'nome' => 'Rede X',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/pessoas/redes/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'Rede X']);
    }

    public function test_store_creates_rede(): void
    {
        $payload = ['nome' => 'Nova Rede', 'ativo' => true];

        $response = $this->postJson('/api/pessoas/redes', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.rede', ['nome' => 'Nova Rede']);
    }

    public function test_update_updates_rede(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.rede')->insert([
            'uuid' => $uuid,
            'nome' => 'Antiga',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['nome' => 'Atualizada', 'ativo' => false];

        $response = $this->putJson("/api/pessoas/redes/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('pessoa.rede', ['nome' => 'Atualizada']);
    }

    public function test_destroy_soft_deletes_rede(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.rede')->insert([
            'uuid' => $uuid,
            'nome' => 'Para Remover',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/pessoas/redes/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('pessoa.rede', ['uuid' => $uuid]);
    }
}
