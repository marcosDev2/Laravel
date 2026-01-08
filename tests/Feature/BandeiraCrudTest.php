<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BandeiraCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('pessoa.bandeira')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'B1', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'B2', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'B3', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/pessoas/bandeiras');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_bandeira(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.bandeira')->insert([
            'uuid' => $uuid,
            'nome' => 'Bandeira X',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/pessoas/bandeiras/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'Bandeira X']);
    }

    public function test_store_creates_bandeira(): void
    {
        $payload = ['nome' => 'Nova Bandeira', 'ativo' => true];

        $response = $this->postJson('/api/pessoas/bandeiras', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.bandeira', ['nome' => 'Nova Bandeira']);
    }

    public function test_update_updates_bandeira(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.bandeira')->insert([
            'uuid' => $uuid,
            'nome' => 'Antiga',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['nome' => 'Atualizada', 'ativo' => false];

        $response = $this->putJson("/api/pessoas/bandeiras/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('pessoa.bandeira', ['nome' => 'Atualizada']);
    }

    public function test_destroy_soft_deletes_bandeira(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.bandeira')->insert([
            'uuid' => $uuid,
            'nome' => 'Para Remover',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/pessoas/bandeiras/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('pessoa.bandeira', ['uuid' => $uuid]);
    }
}
