<?php

namespace Tests\Feature\Auth;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
    }


    public function test_index_returns_paginated_list(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '22288777061',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user1@example.com',
            'nome' => 'Usuário Um',
            'status' => true,
        ]);

        User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '33344455567',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user2@example.com',
            'nome' => 'Usuário Dois',
            'status' => true,
        ]);

        User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '44455566689',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user3@example.com',
            'nome' => 'Usuário Três',
            'status' => false,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/usuarios');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'uuid',
                        'pessoa_uuid',
                        'usuario_empresarial_grupo',
                        'usuario_permissao_grupo',
                        'cpf',
                        'email',
                        'nome',
                        'ativo',
                        'created_at',
                        'deleted_at',
                    ]
                ],
                'links',
                'meta'
            ])
            ->assertJsonCount(4, 'data');
    }

    public function test_index_filters_by_cpf(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '55566677798',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Teste CPF',
            'status' => true,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/usuarios?cpf=99988877766');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['cpf' => '99988877766']);
    }

    public function test_index_filters_by_ativo(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '22288777061',
            'senha' => Hash::make('Senha@123'),
            'email' => 'ativo@example.com',
            'nome' => 'Ativo',
            'status' => true,
        ]);

        User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '33344455567',
            'senha' => Hash::make('Senha@123'),
            'email' => 'inativo@example.com',
            'nome' => 'Inativo',
            'status' => false,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/usuarios?ativo=1');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }


    public function test_show_returns_user_details(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '66677788899',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/usuarios/{$user->uuid}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'uuid' => $user->uuid,
                    'pessoa_uuid' => null,
                    'usuario_empresarial_grupo' => [],
                    'usuario_permissao_grupo' => [],
                    'cpf' => '66677788899',
                    'email' => 'user@example.com',
                    'nome' => 'Usuário Teste',
                    'ativo' => true,
                    'created_at' => null,
                    'deleted_at' => null,
                ]
            ]);
    }

    public function test_show_returns_404_for_nonexistent_user(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $fakeId = (string) Str::uuid();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/usuarios/{$fakeId}");

        $response->assertStatus(404);
    }


    public function test_store_creates_user_successfully(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $grupoEmpresarial = GrupoEmpresarialGrupo::create([
            'nome' => 'Grupo Empresarial Teste',
        ]);

        $grupoPermissao = PermissaoGrupo::create([
            'grupo_nome' => 'Grupo Permissao Teste',
        ]);

        $payload = [
            'cpf' => '77788899901',
            'password' => 'Senha@123',
            'password_confirmation' => 'Senha@123',
            'email' => 'novo@example.com',
            'nome' => 'Novo Usuário',
            'ativo' => true,
            'usuario_empresarial_grupo' => [$grupoEmpresarial->uuid],
            'usuario_permissao_grupo' => [$grupoPermissao->uuid],
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure(['uuid', 'cpf', 'email', 'nome', 'ativo']);

        $this->assertDatabaseHas('auth.usuario', [
            'cpf' => '77788899901',
            'email' => 'novo@example.com',
            'nome' => 'Novo Usuário',
        ]);

        $this->assertDatabaseHas('autorizacao.usuario_empresarial_grupo', [
            'usuario_uuid' => $response->json('uuid'),
            'grupo_empresarial_uuid' => $grupoEmpresarial->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.usuario_permissao_grupo', [
            'usuario_uuid' => $response->json('uuid'),
            'grupo_uuid' => $grupoPermissao->uuid,
        ]);
    }

    public function test_store_fails_with_duplicate_cpf(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '88899901122',
            'senha' => Hash::make('Senha@123'),
            'email' => 'existente@example.com',
            'nome' => 'Existente',
            'status' => true,
        ]);

        $payload = [
            'cpf' => '88899901122',
            'password' => 'Senha@123',
            'password_confirmation' => 'Senha@123',
            'email' => 'novo@example.com',
            'nome' => 'Novo Usuário',
            'ativo' => true,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['cpf']);
    }

    public function test_store_fails_with_weak_password(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $payload = [
            'cpf' => '99912345678',
            'password' => '123456',
            'password_confirmation' => '123456',
            'email' => 'novo@example.com',
            'nome' => 'Novo Usuário',
            'ativo' => true,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_store_fails_without_password_confirmation(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $payload = [
            'cpf' => '99912345678',
            'password' => 'Senha@123',
            'email' => 'novo@example.com',
            'nome' => 'Novo Usuário',
            'ativo' => true,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_store_fails_with_invalid_cpf_checksum(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $payload = [
            'cpf' => '12345678900',
            'password' => 'Senha@123',
            'password_confirmation' => 'Senha@123',
            'email' => 'novo@example.com',
            'nome' => 'Novo Usuário',
            'ativo' => true,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['cpf']);
    }

    public function test_store_fails_with_repeated_digits_cpf(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $payload = [
            'cpf' => '11111111111',
            'password' => 'Senha@123',
            'password_confirmation' => 'Senha@123',
            'email' => 'novo@example.com',
            'nome' => 'Novo Usuário',
            'ativo' => true,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['cpf']);
    }


    public function test_update_modifies_user_partially(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '10123456789',
            'senha' => Hash::make('Senha@123'),
            'email' => 'antigo@example.com',
            'nome' => 'Nome Antigo',
            'status' => true,
        ]);

        $payload = [
            'nome' => 'Nome Atualizado',
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/usuarios/{$user->uuid}", $payload);

        $response->assertStatus(200)
            ->assertJson([
                'nome' => 'Nome Atualizado',
                'email' => 'antigo@example.com',
                'cpf' => '10123456789',
            ]);

        $this->assertDatabaseHas('auth.usuario', [
            'uuid' => $user->uuid,
            'nome' => 'Nome Atualizado',
        ]);
    }

    public function test_update_allows_same_cpf_for_same_user(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '10123456789',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user@example.com',
            'nome' => 'Usuário',
            'status' => true,
        ]);

        $payload = [
            'cpf' => '10123456789',
            'nome' => 'Nome Atualizado',
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/usuarios/{$user->uuid}", $payload);

        $response->assertStatus(200);
    }

    public function test_update_syncs_user_group_links(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '10123456789',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user@example.com',
            'nome' => 'Usuário',
            'status' => true,
        ]);

        $grupoEmpresarialAntigo = GrupoEmpresarialGrupo::create([
            'nome' => 'Grupo Empresarial Antigo',
        ]);

        $grupoEmpresarialNovo = GrupoEmpresarialGrupo::create([
            'nome' => 'Grupo Empresarial Novo',
        ]);

        $grupoPermissaoAntigo = PermissaoGrupo::create([
            'grupo_nome' => 'Grupo Permissao Antigo',
        ]);

        $grupoPermissaoNovo = PermissaoGrupo::create([
            'grupo_nome' => 'Grupo Permissao Novo',
        ]);

        $user->gruposEmpresariais()->sync([$grupoEmpresarialAntigo->uuid]);
        $user->gruposPermissao()->sync([$grupoPermissaoAntigo->uuid]);

        $payload = [
            'usuario_empresarial_grupo' => [$grupoEmpresarialNovo->uuid],
            'usuario_permissao_grupo' => [$grupoPermissaoNovo->uuid],
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/usuarios/{$user->uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('autorizacao.usuario_empresarial_grupo', [
            'usuario_uuid' => $user->uuid,
            'grupo_empresarial_uuid' => $grupoEmpresarialNovo->uuid,
        ]);

        $this->assertDatabaseMissing('autorizacao.usuario_empresarial_grupo', [
            'usuario_uuid' => $user->uuid,
            'grupo_empresarial_uuid' => $grupoEmpresarialAntigo->uuid,
        ]);

        $this->assertDatabaseHas('autorizacao.usuario_permissao_grupo', [
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $grupoPermissaoNovo->uuid,
        ]);

        $this->assertDatabaseMissing('autorizacao.usuario_permissao_grupo', [
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $grupoPermissaoAntigo->uuid,
        ]);
    }

    public function test_update_fails_with_duplicate_cpf_from_other_user(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user1 = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '22288777061',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user1@example.com',
            'nome' => 'Usuário 1',
            'status' => true,
        ]);

        $user2 = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '33344455567',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user2@example.com',
            'nome' => 'Usuário 2',
            'status' => true,
        ]);

        $payload = [
            'cpf' => '33344455567',
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/usuarios/{$user1->uuid}", $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['cpf']);
    }


    public function test_destroy_soft_deletes_user(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '44455566689',
            'senha' => Hash::make('Senha@123'),
            'email' => 'delete@example.com',
            'nome' => 'Deletar',
            'status' => true,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$user->uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('auth.usuario', [
            'uuid' => $user->uuid,
        ]);

        $this->assertDatabaseHas('auth.usuario', [
            'uuid' => $user->uuid,
            'cpf' => '44455566689',
        ]);
    }

    public function test_destroy_deletes_user_tokens(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '55566677798',
            'senha' => Hash::make('Senha@123'),
            'email' => 'delete@example.com',
            'nome' => 'Deletar',
            'status' => true,
        ]);

        $user->createToken('token1');
        $user->createToken('token2');

        $this->assertDatabaseCount('auth.personal_access_tokens', 2);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$user->uuid}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('auth.personal_access_tokens', [
            'tokenable_id' => $user->uuid,
        ]);
    }

    public function test_destroy_allows_cpf_reuse_after_soft_delete(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '66677788899',
            'senha' => Hash::make('Senha@123'),
            'email' => 'delete@example.com',
            'nome' => 'Deletar',
            'status' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$user->uuid}");

        $payload = [
            'cpf' => '66677788899',
            'password' => 'NovaSenha@123',
            'password_confirmation' => 'NovaSenha@123',
            'email' => 'novo@example.com',
            'nome' => 'Novo Usuário',
            'ativo' => true,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $payload);

        $response->assertStatus(201);
    }
}
