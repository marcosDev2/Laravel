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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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
                    ],
                ],
                'links',
                'meta',
            ])
            ->assertJsonMissingPath('data.0.usuario_empresarial_grupo_resumo')
            ->assertJsonMissingPath('data.0.pessoas_juridicas_negadas')
            ->assertJsonMissingPath('data.0.pessoas_juridicas_negadas_resumo')
            ->assertJsonMissingPath('data.0.deleted_at')
            ->assertJsonCount(4, 'data');
    }

    public function test_root_admin_can_access_index_without_explicit_route_permissions(): void
    {
        $root = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'root@example.com',
            'nome' => 'Root',
            'status' => true,
        ]);

        $rootGroup = PermissaoGrupo::create([
            'grupo_nome' => 'ROOT ADMIN',
            'nivel_acesso' => 4,
        ]);

        $root->gruposPermissao()->sync([$rootGroup->uuid]);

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

        $response = $this->actingAs($root, 'sanctum')
            ->getJson('/api/usuarios');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['uuid' => $root->uuid]);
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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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
            ->assertJsonPath('data.uuid', $user->uuid)
            ->assertJsonPath('data.pessoa_uuid', null)
            ->assertJsonPath('data.usuario_empresarial_grupo', [])
            ->assertJsonPath('data.usuario_empresarial_grupo_resumo', [])
            ->assertJsonPath('data.usuario_permissao_grupo', [])
            ->assertJsonPath('data.pessoas_juridicas_negadas', [])
            ->assertJsonPath('data.pessoas_juridicas_negadas_resumo', [])
            ->assertJsonPath('data.cpf', '66677788899')
            ->assertJsonPath('data.email', 'user@example.com')
            ->assertJsonPath('data.nome', 'Usuário Teste')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.created_at', $user->fresh()->created_at?->format('d/m/Y'))
            ->assertJsonPath('data.deleted_at', null);
    }

    public function test_show_returns_group_companies_for_super_admin(): void
    {
        $superAdmin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '77788899900',
            'senha' => Hash::make('Admin@123'),
            'email' => 'superadmin@example.com',
            'nome' => 'Super Admin',
            'status' => true,
        ]);

        $superAdminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'Super Admin',
            'nivel_acesso' => 3,
        ]);

        $superAdmin->gruposPermissao()->sync([$superAdminGroup->uuid]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '66677788899',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $grupo = GrupoEmpresarialGrupo::create([
            'nome' => 'Grupo Empresarial Teste',
        ]);

        $empresaA = $this->createEmpresa('Empresa A', 'Empresa A LTDA');
        $empresaB = $this->createEmpresa('Empresa B', 'Empresa B LTDA');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaA['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaB['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $user->gruposEmpresariais()->sync([$grupo->uuid]);

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->getJson("/api/usuarios/{$user->uuid}");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.usuario_empresarial_grupo_resumo')
            ->assertJsonCount(2, 'data.usuario_empresarial_grupo_resumo.0.empresas')
            ->assertJsonFragment(['uuid' => $empresaA['pessoa_uuid'], 'nome' => 'Empresa A'])
            ->assertJsonFragment(['uuid' => $empresaB['pessoa_uuid'], 'nome' => 'Empresa B']);
    }

    public function test_show_limits_group_companies_to_actor_scope(): void
    {
        $actor = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '88899900011',
            'senha' => Hash::make('Senha@123'),
            'email' => 'actor@example.com',
            'nome' => 'Ator',
            'status' => true,
        ]);

        $actorPermissionGroup = PermissaoGrupo::create([
            'grupo_nome' => 'Nivel 1',
            'nivel_acesso' => 1,
        ]);

        $actor->gruposPermissao()->sync([$actorPermissionGroup->uuid]);

        $grupoVisivel = GrupoEmpresarialGrupo::create([
            'nome' => 'Grupo Visível',
        ]);

        $grupoOculto = GrupoEmpresarialGrupo::create([
            'nome' => 'Grupo Oculto',
        ]);

        $empresaVisivel = $this->createEmpresa('Empresa Visível', 'Empresa Visível LTDA');
        $empresaOculta = $this->createEmpresa('Empresa Oculta', 'Empresa Oculta LTDA');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaVisivel['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupoVisivel->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaOculta['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupoOculto->uuid,
        ]);

        $actor->gruposEmpresariais()->sync([$grupoVisivel->uuid]);

        $target = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '33344455567',
            'senha' => Hash::make('Senha@123'),
            'email' => 'target@example.com',
            'nome' => 'Alvo',
            'status' => true,
        ]);

        $target->gruposEmpresariais()->sync([$grupoVisivel->uuid, $grupoOculto->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->getJson("/api/usuarios/{$target->uuid}");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.usuario_empresarial_grupo_resumo')
            ->assertJsonPath('data.usuario_empresarial_grupo_resumo.0.nome', 'GRUPO VISÍVEL')
            ->assertJsonCount(1, 'data.usuario_empresarial_grupo_resumo.0.empresas')
            ->assertJsonFragment(['uuid' => $empresaVisivel['pessoa_uuid'], 'nome' => 'Empresa Visível'])
            ->assertJsonMissing(['uuid' => $empresaOculta['pessoa_uuid'], 'nome' => 'Empresa Oculta']);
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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

        $grupoEmpresarial = GrupoEmpresarialGrupo::create([
            'nome' => 'Grupo Empresarial Teste',
        ]);

        $empresa = $this->createEmpresa('Empresa do Grupo', 'Empresa do Grupo LTDA');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresa['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupoEmpresarial->uuid,
        ]);

        $admin->gruposEmpresariais()->sync([$grupoEmpresarial->uuid]);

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
            ->assertJsonCount(1, 'usuario_empresarial_grupo_resumo.0.empresas')
            ->assertJsonPath('usuario_empresarial_grupo_resumo.0.empresas.0.uuid', $empresa['pessoa_uuid'])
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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'ADMIN',
            'nivel_acesso' => 2,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'ADMIN',
            'nivel_acesso' => 2,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

    public function test_store_creates_user_with_cnpj_successfully(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'ADMIN',
            'nivel_acesso' => 2,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

        $payload = [
            'cpf' => '04.369.329/0001-85',
            'password' => 'Senha@123',
            'password_confirmation' => 'Senha@123',
            'email' => 'usuario-cnpj@example.com',
            'nome' => 'Usuário CNPJ',
            'ativo' => true,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('cpf', '04369329000185');

        $this->assertDatabaseHas('auth.usuario', [
            'uuid' => $response->json('uuid'),
            'cpf' => '04369329000185',
            'email' => 'usuario-cnpj@example.com',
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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'ADMIN',
            'nivel_acesso' => 2,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'ADMIN',
            'nivel_acesso' => 2,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '52998224725',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user@example.com',
            'nome' => 'Usuário',
            'status' => true,
        ]);

        $payload = [
            'cpf' => '52998224725',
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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $admin->gruposEmpresariais()->sync([$grupoEmpresarialNovo->uuid]);

        $grupoPermissaoAntigo = PermissaoGrupo::create([
            'grupo_nome' => 'Grupo Permissao Antigo',
            'nivel_acesso' => 1,
        ]);

        $grupoPermissaoNovo = PermissaoGrupo::create([
            'grupo_nome' => 'Grupo Permissao Novo',
            'nivel_acesso' => 1,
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

        $this->assertDatabaseHas('autorizacao.permissao_grupo', [
            'uuid' => $grupoPermissaoNovo->uuid,
            'nivel_acesso' => 1,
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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

        $adminGroup = PermissaoGrupo::create([
            'grupo_nome' => 'SUPER ADMIN',
            'nivel_acesso' => 3,
        ]);

        $admin->gruposPermissao()->sync([$adminGroup->uuid]);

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

    public function test_destroy_blocks_self_deletion(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'self@example.com',
            'nome' => 'Self User',
            'status' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/usuarios/{$user->uuid}");

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Você não pode excluir a si mesmo.');

        $this->assertDatabaseHas('auth.usuario', [
            'uuid' => $user->uuid,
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
            'cpf' => '52998224725',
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
