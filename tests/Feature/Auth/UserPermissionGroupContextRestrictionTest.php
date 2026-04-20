<?php

namespace Tests\Feature\Auth;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use App\Services\Auth\AuthTokenService;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserPermissionGroupContextRestrictionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
        $this->withoutMiddleware([
            \App\Http\Middleware\CheckPermissao::class,
            \App\Http\Middleware\RequireAuthContext::class,
        ]);
    }

    public function test_store_user_allows_global_permission_group_in_active_context(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 2, 'ADMIN');
        $accessToken = $this->issueToken($admin, 'posto');
        $globalGroup = $this->createPermissionGroup('GRUPO GLOBAL');

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/usuarios', [
                'cpf' => '52998224725',
                'password' => 'Senha@123',
                'password_confirmation' => 'Senha@123',
                'email' => 'global@example.com',
                'nome' => 'Usuário Global',
                'ativo' => true,
                'usuario_permissao_grupo' => [$globalGroup->uuid],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('usuario_permissao_grupo.0', 'GRUPO GLOBAL');

        $this->assertDatabaseHas('autorizacao.usuario_permissao_grupo', [
            'grupo_uuid' => $globalGroup->uuid,
        ]);
    }

    public function test_store_user_rejects_permission_group_from_other_context(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 2);
        $accessToken = $this->issueToken($admin, 'posto');
        $empresaGroup = $this->createPermissionGroup('GRUPO EMPRESA', $this->tipoUuid('empresa'));

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/usuarios', [
                'cpf' => '39053344705',
                'password' => 'Senha@123',
                'password_confirmation' => 'Senha@123',
                'email' => 'empresa@example.com',
                'nome' => 'Usuário Empresa',
                'ativo' => true,
                'usuario_permissao_grupo' => [$empresaGroup->uuid],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['usuario_permissao_grupo.0']);
    }

    public function test_update_user_rejects_permission_group_from_other_context(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 2);
        $accessToken = $this->issueToken($admin, 'posto');
        $target = $this->createUser();
        $empresaGroup = $this->createPermissionGroup('GRUPO EMPRESA', $this->tipoUuid('empresa'));

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->patchJson("/api/usuarios/{$target->uuid}", [
                'usuario_permissao_grupo' => [$empresaGroup->uuid],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['usuario_permissao_grupo.0']);
    }

    public function test_sync_grupos_permissao_rejects_permission_group_from_other_context(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 2);
        $accessToken = $this->issueToken($admin, 'posto');
        $target = $this->createUser();
        $empresaGroup = $this->createPermissionGroup('GRUPO EMPRESA', $this->tipoUuid('empresa'));

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->putJson("/api/usuarios/{$target->uuid}/grupos-permissao", [
                'grupo_ids' => [$empresaGroup->uuid],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['grupo_ids.0']);
    }

    public function test_store_user_rejects_permission_group_above_actor_level(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 2);
        $accessToken = $this->issueToken($admin, 'posto');
        $highLevelGroup = $this->createPermissionGroup('GRUPO SUPERIOR', null, 5);

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/usuarios', [
                'cpf' => '52998224725',
                'password' => 'Senha@123',
                'password_confirmation' => 'Senha@123',
                'email' => 'high-level@example.com',
                'nome' => 'Usuário Superior',
                'ativo' => true,
                'usuario_permissao_grupo' => [$highLevelGroup->uuid],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['usuario_permissao_grupo.0']);
    }

    public function test_user_without_permission_groups_is_not_treated_as_super_admin(): void
    {
        $user = $this->createUser();

        $this->actingAs($user, 'sanctum');

        $service = app(PermissaoGrupoAccessService::class);

        $this->assertSame(0, $service->currentUserNivelMaximo());
        $this->assertFalse($service->currentUserIsSuperAdmin());
        $this->assertFalse($service->currentUserPodeAcessarNivel(1));
    }

    public function test_store_user_rejects_super_admin_permission_group_without_super_admin_role(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 2, 'ADMIN');
        $accessToken = $this->issueToken($admin, 'posto');
        $superAdminGroup = $this->createPermissionGroup('SUPER ADMIN', null, 3);

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/usuarios', [
                'cpf' => '52998224725',
                'password' => 'Senha@123',
                'password_confirmation' => 'Senha@123',
                'email' => 'superadmin-block@example.com',
                'nome' => 'Usuário Super Admin',
                'ativo' => true,
                'usuario_permissao_grupo' => [$superAdminGroup->uuid],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['usuario_permissao_grupo.0']);
    }

    public function test_super_admin_rejects_root_admin_permission_group(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 3, 'SUPER ADMIN');
        $accessToken = $this->issueToken($admin, 'posto');
        $rootGroup = $this->createPermissionGroup('ROOT ADMIN', null, 4);

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/usuarios', [
                'cpf' => '52998224725',
                'password' => 'Senha@123',
                'password_confirmation' => 'Senha@123',
                'email' => 'root-admin-block@example.com',
                'nome' => 'Usuário Root',
                'ativo' => true,
                'usuario_permissao_grupo' => [$rootGroup->uuid],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['usuario_permissao_grupo.0']);
    }

    public function test_super_admin_can_assign_permission_group_from_other_context(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 3, 'SUPER ADMIN');
        $accessToken = $this->issueToken($admin, 'posto');
        $target = $this->createUser();
        $empresaGroup = $this->createPermissionGroup('GRUPO EMPRESA', $this->tipoUuid('empresa'));

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->patchJson("/api/usuarios/{$target->uuid}", [
                'usuario_permissao_grupo' => [$empresaGroup->uuid],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('usuario_permissao_grupo.0', 'GRUPO EMPRESA');

        $this->assertDatabaseHas('autorizacao.usuario_permissao_grupo', [
            'usuario_uuid' => $target->uuid,
            'grupo_uuid' => $empresaGroup->uuid,
        ]);
    }

    public function test_super_admin_cannot_modify_root_admin_user(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 3, 'SUPER ADMIN');
        $accessToken = $this->issueToken($admin, 'posto');
        $target = $this->createUser();
        $this->createPermissionGroupForUser($target, 4, 'ROOT ADMIN');

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->putJson("/api/usuarios/{$target->uuid}/grupos-permissao", [
                'grupo_ids' => [],
            ]);

        $response->assertStatus(404);
    }

    public function test_root_admin_can_delete_super_admin_user(): void
    {
        $root = $this->createUser();
        $this->createPermissionGroupForUser($root, 4, 'ROOT ADMIN');
        $accessToken = $this->issueToken($root, 'posto');
        $target = $this->createUser();
        $this->createPermissionGroupForUser($target, 3, 'SUPER ADMIN');

        $response = $this->actingAs($root, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->deleteJson("/api/usuarios/{$target->uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('auth.usuario', [
            'uuid' => $target->uuid,
        ]);
    }

    public function test_super_admin_cannot_delete_root_admin_user(): void
    {
        $admin = $this->createUser();
        $this->createPermissionGroupForUser($admin, 3, 'SUPER ADMIN');
        $accessToken = $this->issueToken($admin, 'posto');
        $target = $this->createUser();
        $this->createPermissionGroupForUser($target, 4, 'ROOT ADMIN');

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->deleteJson("/api/usuarios/{$target->uuid}");

        $response->assertStatus(404);
    }

    public function test_show_keeps_existing_permission_groups_in_payload_for_manager(): void
    {
        $admin = $this->createUser();
        $group = $this->createPermissionGroupForUser($admin, 2);
        $accessToken = $this->issueToken($admin, 'posto');
        $scopeGroup = $this->createBusinessGroup();

        $admin->gruposEmpresariais()->sync([$scopeGroup->uuid]);

        $permissionUuid = (string) Str::uuid();

        DB::table('autorizacao.permissao')->insert([
            'uuid' => $permissionUuid,
            'base' => 'CONFIGURACAO/USUARIOS',
            'metodo' => 'GET',
            'campo' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('autorizacao.permissao_grupo_permissao')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_uuid' => $group->uuid,
            'permissao_uuid' => $permissionUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $target = $this->createUser();
        $target->gruposEmpresariais()->sync([$scopeGroup->uuid]);
        $target->gruposPermissao()->sync([$group->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->withHeader('Authorization', 'Bearer '.$accessToken)
            ->getJson("/api/usuarios/{$target->uuid}");

        $response->assertOk()
            ->assertJsonPath('data.usuario_permissao_grupo.0', $group->uuid);
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => (string) random_int(10000000000, 99999999999),
            'senha' => Hash::make('Senha@123'),
            'email' => sprintf('user.%s@example.com', Str::lower(Str::random(8))),
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);
    }

    private function createPermissionGroup(string $nome, ?string $tipoPessoaPermitidoUuid = null, int $nivelAcesso = 1): PermissaoGrupo
    {
        return PermissaoGrupo::create([
            'grupo_nome' => $nome,
            'tipo_pessoa_permitido_uuid' => $tipoPessoaPermitidoUuid,
            'nivel_acesso' => $nivelAcesso,
        ]);
    }

    private function createPermissionGroupForUser(User $user, int $nivelAcesso, string $nome = 'GRUPO CONTROLE'): PermissaoGrupo
    {
        $group = $this->createPermissionGroup($nome, null, $nivelAcesso);

        DB::table('autorizacao.usuario_permissao_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $group->uuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $group;
    }

    private function createBusinessGroup(): \App\Models\Autorizacao\GrupoEmpresarialGrupo
    {
        return \App\Models\Autorizacao\GrupoEmpresarialGrupo::create([
            'nome' => 'GRUPO EMPRESARIAL TESTE',
        ]);
    }

    private function tipoUuid(string $tipo): string
    {
        return (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', $tipo)
            ->value('uuid');
    }

    private function issueToken(User $user, string $contextoTipoPessoa): string
    {
        $result = app(AuthTokenService::class)->issueTokenPair($user, [
            'contexto_tipo_pessoa' => $contextoTipoPessoa,
            'contexto_pessoa_uuid' => (string) Str::uuid(),
        ]);

        foreach ($result['cookies'] as $cookie) {
            if ($cookie->getName() === (string) config('auth.cookie.access_name', 'access_token')) {
                return (string) $cookie->getValue();
            }
        }

        $this->fail('Access token cookie não encontrada.');
    }
}
