<?php

namespace Tests\Feature\Auth;

use App\Models\Autorizacao\GrupoEmpresarial;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\Permissao;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\Crm\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
                        'usuario_empresarial_grupo_resumo',
                        'usuario_permissao_grupo',
                        'pessoas_juridicas_negadas',
                        'pessoas_juridicas_negadas_resumo',
                        'cpf',
                        'email',
                        'nome',
                        'ativo',
                        'created_at',
                        'deleted_at',
                    ],
                ],
                'links',
                'meta',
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
            ->getJson('/api/usuarios?cpf=55566677798');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['cpf' => '55566677798']);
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
                    'usuario_empresarial_grupo_resumo' => [],
                    'usuario_permissao_grupo' => [],
                    'pessoas_juridicas_negadas' => [],
                    'pessoas_juridicas_negadas_resumo' => [],
                    'cpf' => '66677788899',
                    'email' => 'user@example.com',
                    'nome' => 'Usuário Teste',
                    'ativo' => true,
                    'created_at' => null,
                    'deleted_at' => null,
                ],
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
            'cpf' => '52998224725',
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
            ->assertJsonStructure([
                'uuid',
                'cpf',
                'email',
                'nome',
                'ativo',
                'usuario_empresarial_grupo',
                'usuario_empresarial_grupo_resumo',
                'pessoas_juridicas_negadas',
                'pessoas_juridicas_negadas_resumo',
            ])
            ->assertJsonPath('usuario_empresarial_grupo.0', $grupoEmpresarial->uuid)
            ->assertJsonCount(1, 'usuario_empresarial_grupo_resumo')
            ->assertJsonCount(0, 'pessoas_juridicas_negadas');

        $this->assertDatabaseHas('auth.usuario', [
            'cpf' => '52998224725',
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

    public function test_store_creates_user_with_denied_permissions(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $grupoPermissao = PermissaoGrupo::create([
            'grupo_nome' => 'Grupo Permissao Cadastro',
        ]);

        $permissaoNegada = Permissao::create([
            'base' => 'CONFIGURACAO/USUARIOS',
            'metodo' => 'DELETE',
            'campo' => null,
        ]);

        $payload = [
            'cpf' => '39053344705',
            'password' => 'Senha@123',
            'password_confirmation' => 'Senha@123',
            'email' => 'novo-com-negada@example.com',
            'nome' => 'Novo Usuário Negada',
            'ativo' => true,
            'usuario_permissao_grupo' => [$grupoPermissao->uuid],
            'usuario_permissao_negada' => [$permissaoNegada->uuid],
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('autorizacao.usuario_permissao_negada', [
            'usuario_uuid' => $response->json('uuid'),
            'permissao_uuid' => $permissaoNegada->uuid,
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
        $response->assertJsonPath('usuario_empresarial_grupo.0', $grupoEmpresarialNovo->uuid);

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

    public function test_sync_grupos_empresariais_prunes_pessoas_juridicas_negadas_out_of_scope(): void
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

        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);

        $pessoaAUuid = (string) Str::uuid();
        $pessoaBUuid = (string) Str::uuid();

        $this->createPessoaJuridica($pessoaAUuid, 'EMPRESA A', '11111111111111');
        $this->createPessoaJuridica($pessoaBUuid, 'EMPRESA B', '22222222222222');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $pessoaAUuid,
            'grupo_empresarial_uuid' => $grupoA->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $pessoaBUuid,
            'grupo_empresarial_uuid' => $grupoB->uuid,
        ]);

        $user->gruposEmpresariais()->sync([$grupoA->uuid]);

        DB::table('autorizacao.pessoa_juridica_negada')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'pessoa_uuid' => $pessoaAUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/{$user->uuid}/grupos-empresariais", [
                'grupo_ids' => [$grupoB->uuid],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.usuario_empresarial_grupo.0', $grupoB->uuid)
            ->assertJsonCount(0, 'data.pessoas_juridicas_negadas');

        $this->assertDatabaseMissing('autorizacao.pessoa_juridica_negada', [
            'usuario_uuid' => $user->uuid,
            'pessoa_uuid' => $pessoaAUuid,
        ]);
    }

    public function test_sync_pessoas_juridicas_negadas_accepts_only_pessoas_in_user_scope(): void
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

        $grupo = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $pessoaUuid = (string) Str::uuid();

        $this->createPessoaJuridica($pessoaUuid, 'EMPRESA A', '11111111111111');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $pessoaUuid,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $user->gruposEmpresariais()->sync([$grupo->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/{$user->uuid}/pessoas-juridicas-negadas", [
                'pessoa_uuids' => [$pessoaUuid],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.pessoas_juridicas_negadas.0', $pessoaUuid)
            ->assertJsonPath('data.pessoas_juridicas_negadas_resumo.0.uuid', $pessoaUuid);

        $this->assertDatabaseHas('autorizacao.pessoa_juridica_negada', [
            'usuario_uuid' => $user->uuid,
            'pessoa_uuid' => $pessoaUuid,
        ]);
    }

    public function test_sync_pessoas_juridicas_negadas_rejects_pessoa_outside_user_scope(): void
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

        $grupo = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $pessoaDentroUuid = (string) Str::uuid();
        $pessoaForaUuid = (string) Str::uuid();

        $this->createPessoaJuridica($pessoaDentroUuid, 'EMPRESA DENTRO', '11111111111111');
        $this->createPessoaJuridica($pessoaForaUuid, 'EMPRESA FORA', '22222222222222');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $pessoaDentroUuid,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $user->gruposEmpresariais()->sync([$grupo->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/{$user->uuid}/pessoas-juridicas-negadas", [
                'pessoa_uuids' => [$pessoaForaUuid],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pessoa_uuids']);

        $this->assertDatabaseMissing('autorizacao.pessoa_juridica_negada', [
            'usuario_uuid' => $user->uuid,
            'pessoa_uuid' => $pessoaForaUuid,
        ]);
    }

    public function test_empresarial_returns_consolidated_business_payload(): void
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

        $grupo = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $pessoaUuid = (string) Str::uuid();

        $this->createPessoaJuridica($pessoaUuid, 'EMPRESA A', '11111111111111');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $pessoaUuid,
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $user->gruposEmpresariais()->sync([$grupo->uuid]);

        DB::table('autorizacao.pessoa_juridica_negada')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'pessoa_uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/usuarios/{$user->uuid}/empresarial");

        $response->assertStatus(200)
            ->assertJsonPath('usuario_empresarial_grupo.0', $grupo->uuid)
            ->assertJsonPath('usuario_empresarial_grupo_resumo.0.uuid', $grupo->uuid)
            ->assertJsonPath('pessoas_juridicas_negadas.0', $pessoaUuid)
            ->assertJsonPath('pessoas_juridicas_negadas_resumo.0.uuid', $pessoaUuid);
    }

    public function test_empresarial_grupo_empresas_returns_only_companies_from_selected_group(): void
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

        $grupo = GrupoEmpresarialGrupo::create([
            'nome' => 'GRUPO A',
        ]);

        $outroGrupo = GrupoEmpresarialGrupo::create([
            'nome' => 'GRUPO B',
        ]);

        $empresaA = $this->createEmpresa('EMPRESA A', 'Fantasia A');
        $empresaB = $this->createEmpresa('EMPRESA B', 'Fantasia B');
        $empresaForaDoGrupo = $this->createEmpresa('EMPRESA FORA', 'Fantasia Fora');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaA['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaB['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaForaDoGrupo['pessoa_uuid'],
            'grupo_empresarial_uuid' => $outroGrupo->uuid,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/usuarios/{$user->uuid}/empresarial/{$grupo->uuid}/empresas");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.uuid', $empresaA['empresa_uuid'])
            ->assertJsonPath('data.0.name', 'Fantasia A')
            ->assertJsonPath('data.0.nome_fantasia', 'Fantasia A')
            ->assertJsonPath('data.1.uuid', $empresaB['empresa_uuid'])
            ->assertJsonPath('data.1.name', 'Fantasia B')
            ->assertJsonPath('data.1.nome_fantasia', 'Fantasia B');

    }

    public function test_empresarial_grupos_empresas_returns_companies_grouped_by_each_group(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin2@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '10123456780',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user2@example.com',
            'nome' => 'Usuário 2',
            'status' => true,
        ]);

        $grupoA = GrupoEmpresarialGrupo::create([
            'nome' => 'GRUPO A',
        ]);

        $grupoB = GrupoEmpresarialGrupo::create([
            'nome' => 'GRUPO B',
        ]);

        $empresaA = $this->createEmpresa('EMPRESA A', 'Fantasia A');
        $empresaB = $this->createEmpresa('EMPRESA B', 'Fantasia B');
        $empresaC = $this->createEmpresa('EMPRESA C', 'Fantasia C');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaA['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupoA->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaB['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupoA->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaC['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupoB->uuid,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios/'.$user->uuid.'/empresarial/empresas', [
                'grupo_uuids' => [$grupoA->uuid, $grupoB->uuid],
            ]);

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.grupo_uuid', $grupoA->uuid)
            ->assertJsonPath('data.0.grupo_nome', 'GRUPO A')
            ->assertJsonCount(2, 'data.0.empresas')
            ->assertJsonPath('data.0.empresas.0.uuid', $empresaA['empresa_uuid'])
            ->assertJsonPath('data.0.empresas.1.uuid', $empresaB['empresa_uuid'])
            ->assertJsonPath('data.1.grupo_uuid', $grupoB->uuid)
            ->assertJsonPath('data.1.grupo_nome', 'GRUPO B')
            ->assertJsonCount(1, 'data.1.empresas')
            ->assertJsonPath('data.1.empresas.0.uuid', $empresaC['empresa_uuid']);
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

    private function createEmpresa(string $nome, ?string $nomeFantasia = null): array
    {
        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();

        $this->createPessoaJuridica($pessoaUuid, $nome, str_pad((string) random_int(1, 99999999999999), 14, '0', STR_PAD_LEFT));

        if ($nomeFantasia !== null) {
            DB::table('crm.juridica')->insert([
                'pessoa_uuid' => $pessoaUuid,
                'uuid' => (string) Str::uuid(),
                'nome_fantasia' => $nomeFantasia,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Empresa::create([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
        ]);

        return [
            'pessoa_uuid' => $pessoaUuid,
            'empresa_uuid' => $empresaUuid,
        ];
    }

    private function createPessoaJuridica(string $uuid, string $nome, string $cpfCnpj): void
    {
        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'pf_pj' => 'PJ',
            'nome' => $nome,
            'cpf_cnpj' => $cpfCnpj,
            'empresa' => true,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
