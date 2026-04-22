<?php

namespace Tests\Feature\Comercial;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResponsavelAltaDirecaoCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_index_returns_paginated_list(): void
    {
        $user = $this->createAuthenticatedUser();
        $now = now();

        DB::table('comercial.responsavel_alta_direcao')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'ANA DIRETORA',
                'ativo' => true,
                'telefone' => '(65) 99999-0001',
                'email' => 'ana.diretora@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'BRUNO DIRETOR',
                'ativo' => false,
                'telefone' => '(65) 99999-0002',
                'email' => 'bruno.diretor@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/comercial/responsaveis-alta-direcao');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonCount(2, 'data');
    }

    public function test_index_filters_by_nome_email_and_ativo(): void
    {
        $user = $this->createAuthenticatedUser();
        $now = now();

        DB::table('comercial.responsavel_alta_direcao')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'ANA DIRETORA',
                'ativo' => true,
                'telefone' => '(65) 99999-0001',
                'email' => 'ana.diretora@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'ANA CONSELHEIRA',
                'ativo' => false,
                'telefone' => '(65) 99999-0002',
                'email' => 'ana.conselheira@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CARLA DIRETORA',
                'ativo' => true,
                'telefone' => '(65) 99999-0003',
                'email' => 'carla@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/comercial/responsaveis-alta-direcao?nome=ana&email=ana.diretora&ativo=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'ANA DIRETORA');
    }

    public function test_show_returns_responsavel_alta_direcao(): void
    {
        $user = $this->createAuthenticatedUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.responsavel_alta_direcao')->insert([
            'uuid' => $uuid,
            'nome' => 'RESPONSAVEL TESTE',
            'ativo' => true,
            'telefone' => '(65) 99999-1111',
            'email' => 'responsavel@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/comercial/responsaveis-alta-direcao/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', 'RESPONSAVEL TESTE');
    }

    public function test_store_creates_responsavel_alta_direcao_with_implicit_ativo_true(): void
    {
        $user = $this->createAuthenticatedUser();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/responsaveis-alta-direcao', [
                'nome' => '  Ana Diretora  ',
                'telefone' => ' (65) 99999-0001 ',
                'email' => ' ANA.DIRETORA@EXAMPLE.COM ',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'ANA DIRETORA')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.telefone', '(65) 99999-0001')
            ->assertJsonPath('data.email', 'ana.diretora@example.com');

        $this->assertDatabaseHas('comercial.responsavel_alta_direcao', [
            'nome' => 'ANA DIRETORA',
            'ativo' => true,
            'telefone' => '(65) 99999-0001',
            'email' => 'ana.diretora@example.com',
        ]);
    }

    public function test_store_returns_422_for_missing_or_invalid_email(): void
    {
        $user = $this->createAuthenticatedUser();

        $missingEmailResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/responsaveis-alta-direcao', [
                'nome' => 'SEM EMAIL',
            ]);

        $missingEmailResponse->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $invalidEmailResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/responsaveis-alta-direcao', [
                'nome' => 'EMAIL INVALIDO',
                'email' => 'email-invalido',
            ]);

        $invalidEmailResponse->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_store_returns_422_for_duplicate_nome(): void
    {
        $user = $this->createAuthenticatedUser();
        $now = now();

        DB::table('comercial.responsavel_alta_direcao')->insert([
            'uuid' => (string) Str::uuid(),
            'nome' => 'ANA DIRETORA',
            'ativo' => true,
            'telefone' => '(65) 99999-0001',
            'email' => 'ana.diretora@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/comercial/responsaveis-alta-direcao', [
                'nome' => 'ana diretora',
                'telefone' => '(65) 99999-2222',
                'email' => 'outra@example.com',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Já existe um responsável da alta direção com este nome.');
    }

    public function test_update_updates_responsavel_alta_direcao(): void
    {
        $user = $this->createAuthenticatedUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.responsavel_alta_direcao')->insert([
            'uuid' => $uuid,
            'nome' => 'ANTIGO',
            'ativo' => true,
            'telefone' => '(65) 99999-0001',
            'email' => 'antigo@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/responsaveis-alta-direcao/{$uuid}", [
                'nome' => '  Novo Responsavel  ',
                'ativo' => false,
                'telefone' => ' (65) 99999-9999 ',
                'email' => ' NOVO@EXAMPLE.COM ',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'NOVO RESPONSAVEL')
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.telefone', '(65) 99999-9999')
            ->assertJsonPath('data.email', 'novo@example.com');

        $this->assertDatabaseHas('comercial.responsavel_alta_direcao', [
            'uuid' => $uuid,
            'nome' => 'NOVO RESPONSAVEL',
            'ativo' => false,
            'telefone' => '(65) 99999-9999',
            'email' => 'novo@example.com',
        ]);
    }

    public function test_destroy_soft_deletes_responsavel_alta_direcao(): void
    {
        $user = $this->createAuthenticatedUser();
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.responsavel_alta_direcao')->insert([
            'uuid' => $uuid,
            'nome' => 'EXCLUIR RESPONSAVEL',
            'ativo' => true,
            'telefone' => '(65) 99999-0001',
            'email' => 'excluir@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/comercial/responsaveis-alta-direcao/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.responsavel_alta_direcao', [
            'uuid' => $uuid,
        ]);
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('responsavel-alta-direcao-%d@example.com', self::$sequence),
            'nome' => 'USUARIO RESPONSAVEL ALTA DIRECAO ' . self::$sequence,
            'cpf' => str_pad((string) (19000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
