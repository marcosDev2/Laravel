<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TmsCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('pessoa.tms')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'T1', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'T2', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'T3', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/pessoas/tms');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_tms(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.tms')->insert([
            'uuid' => $uuid,
            'nome' => 'TMS X',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/pessoas/tms/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'TMS X']);
    }

    public function test_store_creates_tms(): void
    {
        $payload = ['nome' => 'Novo TMS', 'ativo' => true];

        $response = $this->postJson('/api/pessoas/tms', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.tms', ['nome' => 'Novo TMS']);
    }

    public function test_update_updates_tms(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.tms')->insert([
            'uuid' => $uuid,
            'nome' => 'Antigo',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['nome' => 'Atualizado', 'ativo' => false];

        $response = $this->putJson("/api/pessoas/tms/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('pessoa.tms', ['nome' => 'Atualizado']);
    }

    public function test_destroy_soft_deletes_tms(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.tms')->insert([
            'uuid' => $uuid,
            'nome' => 'Para Remover',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/pessoas/tms/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('pessoa.tms', ['uuid' => $uuid]);
    }
}
