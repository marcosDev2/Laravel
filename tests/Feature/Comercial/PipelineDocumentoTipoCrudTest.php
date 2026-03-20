<?php

namespace Tests\Feature\Comercial;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PipelineDocumentoTipoCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_index_returns_paginated_document_type_list(): void
    {
        $user = $this->createAuthenticatedUser();
        $now = now();

        DB::table('comercial.pipeline_documento_tipo')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CONTRATO SOCIAL',
                'somente_transportadora' => false,
                'ordem' => 2,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'DRE',
                'somente_transportadora' => true,
                'ordem' => 1,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/comercial/pipeline-documento-tipos');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('data.0.nome', 'DRE')
            ->assertJsonPath('data.1.nome', 'CONTRATO SOCIAL');
    }

    public function test_store_creates_document_type_with_implicit_ativo_true(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/pipeline-documento-tipos', [
                'nome' => '  Contrato Social / Alteração  ',
                'somente_transportadora' => false,
                'ordem' => 1,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'CONTRATO SOCIAL / ALTERAÇÃO')
            ->assertJsonPath('data.somente_transportadora', false)
            ->assertJsonPath('data.ordem', 1)
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('comercial.pipeline_documento_tipo', [
            'nome' => 'CONTRATO SOCIAL / ALTERAÇÃO',
            'somente_transportadora' => false,
            'ordem' => 1,
            'ativo' => true,
        ]);
    }

    public function test_store_returns_422_for_duplicate_nome(): void
    {
        $user = $this->createAuthenticatedUser();
        $now = now();

        DB::table('comercial.pipeline_documento_tipo')->insert([
            'uuid' => (string) Str::uuid(),
            'nome' => 'FICHA CADASTRAL',
            'somente_transportadora' => false,
            'ordem' => 1,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/pipeline-documento-tipos', [
                'nome' => 'ficha cadastral',
                'somente_transportadora' => false,
                'ordem' => 2,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe um tipo de documento com este nome.');
    }

    public function test_update_updates_document_type(): void
    {
        $user = $this->createAuthenticatedUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.pipeline_documento_tipo')->insert([
            'uuid' => $uuid,
            'nome' => 'CONTRATO',
            'somente_transportadora' => false,
            'ordem' => 1,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pipeline-documento-tipos/{$uuid}", [
                'nome' => '  Contrato de Análise  ',
                'somente_transportadora' => true,
                'ordem' => 8,
                'ativo' => false,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'CONTRATO DE ANÁLISE')
            ->assertJsonPath('data.somente_transportadora', true)
            ->assertJsonPath('data.ordem', 8)
            ->assertJsonPath('data.ativo', false);

        $this->assertDatabaseHas('comercial.pipeline_documento_tipo', [
            'uuid' => $uuid,
            'nome' => 'CONTRATO DE ANÁLISE',
            'somente_transportadora' => true,
            'ordem' => 8,
            'ativo' => false,
        ]);
    }

    public function test_destroy_soft_deletes_document_type(): void
    {
        $user = $this->createAuthenticatedUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.pipeline_documento_tipo')->insert([
            'uuid' => $uuid,
            'nome' => 'SPED ECF',
            'somente_transportadora' => true,
            'ordem' => 10,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/pipeline-documento-tipos/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.pipeline_documento_tipo', ['uuid' => $uuid]);
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('pipeline-documento-tipo.%d@example.com', self::$sequence),
            'nome' => 'USUARIO PIPELINE DOCUMENTO TIPO ' . self::$sequence,
            'cpf' => str_pad((string) (11000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
