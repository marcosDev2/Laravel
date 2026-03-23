<?php

namespace Tests\Feature\Comercial;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class MotivoReprovacaoCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_index_returns_paginated_motivos_reprovacao(): void
    {
        $user = $this->createAuthenticatedUser();
        $now = now();

        DB::table('comercial.motivo_reprovacao')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'DOCUMENTACAO INCOMPLETA',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'SEM LIMITE DE CREDITO',
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/comercial/motivos-reprovacao');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonCount(2, 'data');
    }

    public function test_index_filters_by_nome_and_ativo(): void
    {
        $user = $this->createAuthenticatedUser();
        $now = now();

        DB::table('comercial.motivo_reprovacao')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'DOCUMENTACAO DESATUALIZADA',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'DOCUMENTACAO INVALIDA',
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'RISCO ACIMA DO ACEITAVEL',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/comercial/motivos-reprovacao?nome=documentacao&ativo=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'DOCUMENTACAO DESATUALIZADA');
    }

    public function test_show_returns_motivo_reprovacao(): void
    {
        $user = $this->createAuthenticatedUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.motivo_reprovacao')->insert([
            'uuid' => $uuid,
            'nome' => 'CADASTRO NAO APROVADO',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/motivos-reprovacao/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', 'CADASTRO NAO APROVADO');
    }

    public function test_store_creates_motivo_reprovacao_with_implicit_ativo_true(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/motivos-reprovacao', [
                'nome' => '  Documentacao inconsistente  ',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'DOCUMENTACAO INCONSISTENTE')
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('comercial.motivo_reprovacao', [
            'nome' => 'DOCUMENTACAO INCONSISTENTE',
            'ativo' => true,
        ]);
    }

    public function test_store_returns_422_for_duplicate_nome(): void
    {
        $user = $this->createAuthenticatedUser();
        $now = now();

        DB::table('comercial.motivo_reprovacao')->insert([
            'uuid' => (string) Str::uuid(),
            'nome' => 'CLIENTE INADIMPLENTE',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/motivos-reprovacao', [
                'nome' => 'cliente inadimplente',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe um motivo de reprovacao com este nome.');
    }

    public function test_update_updates_motivo_reprovacao(): void
    {
        $user = $this->createAuthenticatedUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.motivo_reprovacao')->insert([
            'uuid' => $uuid,
            'nome' => 'MOTIVO ANTIGO',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/motivos-reprovacao/{$uuid}", [
                'nome' => '  Analise documental reprovada  ',
                'ativo' => false,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'ANALISE DOCUMENTAL REPROVADA')
            ->assertJsonPath('data.ativo', false);

        $this->assertDatabaseHas('comercial.motivo_reprovacao', [
            'uuid' => $uuid,
            'nome' => 'ANALISE DOCUMENTAL REPROVADA',
            'ativo' => false,
        ]);
    }

    public function test_destroy_soft_deletes_motivo_reprovacao(): void
    {
        $user = $this->createAuthenticatedUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.motivo_reprovacao')->insert([
            'uuid' => $uuid,
            'nome' => 'SEM GARANTIAS SUFICIENTES',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/motivos-reprovacao/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.motivo_reprovacao', ['uuid' => $uuid]);
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('motivo-reprovacao.%d@example.com', self::$sequence),
            'nome' => 'USUARIO MOTIVO REPROVACAO ' . self::$sequence,
            'cpf' => str_pad((string) (13000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
