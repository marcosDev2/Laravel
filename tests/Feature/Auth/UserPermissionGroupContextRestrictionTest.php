<?php

namespace Tests\Feature\Auth;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use App\Services\Auth\AuthTokenService;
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

    private function createPermissionGroupForUser(User $user, int $nivelAcesso): PermissaoGrupo
    {
        $group = $this->createPermissionGroup('GRUPO CONTROLE', null, $nivelAcesso);

        DB::table('autorizacao.usuario_permissao_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $group->uuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $group;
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
