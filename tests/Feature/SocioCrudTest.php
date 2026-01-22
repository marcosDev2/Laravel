<?php

namespace Tests\Feature;

use App\Models\Crm\Pessoa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Support\Str;

class SocioCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $response = $this->getJson('/api/crm/socios');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_store_creates_socio(): void
    {
        // Criar uma pessoa física primeiro
        $pessoaUuid = (string) Str::uuid();
        $pessoaId = DB::table('pessoa.pessoa')->insertGetId([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João Sócio',
            'cliente' => false,
            'fornecedor' => false,
            'socio' => false, // Inicialmente não é sócio
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $payload = [
            'pessoa_uuid' => $pessoaUuid,
        ];

        $response = $this->postJson('/api/crm/socios', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.socio', ['pessoa_id' => $pessoaId]);
        $this->assertDatabaseHas('pessoa.pessoa', ['uuid' => $pessoaUuid, 'socio' => true]);
    }

    public function test_show_returns_socio(): void
    {
        // Criar pessoa e sócio
        $pessoaUuid = (string) Str::uuid();
        $pessoaId = DB::table('pessoa.pessoa')->insertGetId([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João Sócio',
            'cliente' => false,
            'fornecedor' => false,
            'socio' => true,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pessoa.socio')->insert([
            'pessoa_id' => $pessoaId,
            'uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson("/api/crm/socios/{$pessoaUuid}");

        $response->assertStatus(200)
            ->assertJsonFragment(['nome' => 'João Sócio']);
    }

    public function test_update_updates_socio(): void
    {
        // Criar pessoa e sócio
        $pessoaUuid = (string) Str::uuid();
        $pessoaId = DB::table('pessoa.pessoa')->insertGetId([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João Sócio',
            'cliente' => false,
            'fornecedor' => false,
            'socio' => true,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pessoa.socio')->insert([
            'pessoa_id' => $pessoaId,
            'uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $payload = [
            // Por enquanto sem campos para atualizar
        ];

        $response = $this->putJson("/api/crm/socios/{$pessoaUuid}", $payload);

        $response->assertStatus(200);
    }

    public function test_destroy_deletes_socio(): void
    {
        // Criar pessoa e sócio
        $pessoaUuid = (string) Str::uuid();
        $pessoaId = DB::table('pessoa.pessoa')->insertGetId([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João Sócio',
            'cliente' => false,
            'fornecedor' => false,
            'socio' => true,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pessoa.socio')->insert([
            'pessoa_id' => $pessoaId,
            'uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->deleteJson("/api/crm/socios/{$pessoaUuid}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('pessoa.socio', ['uuid' => $pessoaUuid]);
        $this->assertDatabaseHas('pessoa.pessoa', ['uuid' => $pessoaUuid, 'socio' => false]);
    }
}