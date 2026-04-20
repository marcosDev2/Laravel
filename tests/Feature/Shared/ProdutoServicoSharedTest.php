<?php

namespace Tests\Feature\Shared;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProdutoServicoSharedTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
            'ativo' => true,
        ]);
    }

    public function test_index_returns_paginated_list(): void
    {
        $user = $this->createUser();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CIOT',
                'codigo' => 'CIOT',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'FRETE DIGITAL',
                'codigo' => 'FRETE',
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/shared/produto-servicos');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonCount(2, 'data')
            ->assertJsonMissingPath('data.0.created_at')
            ->assertJsonMissingPath('data.0.updated_at')
            ->assertJsonMissingPath('data.0.deleted_at')
            ->assertJsonMissingPath('data.0.empresa_uuid');
    }

    public function test_index_filters_by_codigo(): void
    {
        $user = $this->createUser();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CIOT',
                'codigo' => 'CIOT',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'FRETE DIGITAL',
                'codigo' => 'FRETE',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/shared/produto-servicos?codigo=frete');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo', 'FRETE')
            ->assertJsonMissingPath('data.0.empresa_uuid');
    }

    public function test_show_returns_produto_servico(): void
    {
        $user = $this->createUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'DOCUMENTO DE FRETE',
            'codigo' => 'FRETE',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/shared/produto-servicos/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.data.uuid', $uuid)
            ->assertJsonPath('data.data.nome', 'DOCUMENTO DE FRETE')
            ->assertJsonPath('data.data.codigo', 'FRETE')
            ->assertJsonMissingPath('data.data.created_at')
            ->assertJsonMissingPath('data.data.updated_at')
            ->assertJsonMissingPath('data.data.deleted_at')
            ->assertJsonMissingPath('data.data.empresa_uuid');
    }
}
