<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\AuthTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware();
    }

    public function test_denies_when_permission_exists_but_user_has_no_group_with_it(): void
    {
        $user = $this->createUser();
        $this->createRoutePermission('USUARIOS', 'GET');

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/usuarios');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Você não tem permissão para acessar este recurso.',
                'base' => 'USUARIOS',
                'metodo' => 'GET',
            ]);
    }

    public function test_allows_when_user_group_has_route_permission(): void
    {
        $user = $this->createUser();
        $permissionUuid = $this->createRoutePermission('USUARIOS', 'GET');
        $groupUuid = $this->createPermissionGroup('GESTOR');

        DB::table('autorizacao.permissao_grupo_permissao')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_uuid' => $groupUuid,
            'permissao_uuid' => $permissionUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('autorizacao.usuario_permissao_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $groupUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/usuarios');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta', 'links']);
    }

    public function test_denies_when_permission_is_explicitly_negated_for_user(): void
    {
        $user = $this->createUser();
        $permissionUuid = $this->createRoutePermission('USUARIOS', 'GET');
        $groupUuid = $this->createPermissionGroup('OPERADOR');

        DB::table('autorizacao.permissao_grupo_permissao')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_uuid' => $groupUuid,
            'permissao_uuid' => $permissionUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('autorizacao.usuario_permissao_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $groupUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('autorizacao.usuario_permissao_negada')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'permissao_uuid' => $permissionUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/usuarios');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Você não tem permissão para acessar este recurso.',
                'base' => 'USUARIOS',
                'metodo' => 'GET',
            ]);
    }

    public function test_allows_when_route_has_no_registered_permission(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/usuarios');

        $response->assertStatus(200);
    }

    public function test_skips_permission_check_for_mobile_self_service_route_even_when_permission_exists(): void
    {
        $user = $this->createUser();
        $this->createRoutePermission('MOBILE-REGISTER-INIT/DOCUMENTOS-REQUERIDOS', 'GET');

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/documentos-requeridos');

        $response->assertOk();
    }

    public function test_skips_permission_check_for_mobile_bank_list_route_even_when_permission_exists(): void
    {
        $user = $this->createUser();
        $this->createRoutePermission('MOBILE-REGISTER-INIT/BANCOS', 'GET');

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/bancos?per_page=30');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links']);
    }

    public function test_skips_permission_check_for_firebase_notification_self_service_route_even_when_permission_exists(): void
    {
        $user = $this->createUser();
        $this->createRoutePermission('NOTIFICACAOFIREBASE/ONCHANGE', 'PATCH');

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/notificacaoFirebase/onChange', [
                'fcm_token' => 'token-sem-permissao-explicita',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.fcm_token', 'token-sem-permissao-explicita');
    }

    public function test_mobile_admin_route_still_requires_permission(): void
    {
        $user = $this->createUser();
        $this->createRoutePermission('MOBILE-REGISTER-INIT/USUARIOS', 'GET');

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/usuarios');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Você não tem permissão para acessar este recurso.',
                'base' => 'MOBILE-REGISTER-INIT/USUARIOS',
                'metodo' => 'GET',
            ]);
    }

    public function test_denies_when_group_type_does_not_match_current_context(): void
    {
        [$user, $accessToken] = $this->createUserWithContext('posto');
        $permissionUuid = $this->createRoutePermission('USUARIOS', 'GET');
        $tipoEmpresaUuid = $this->tipoPessoaPermitidoUuid('empresa');
        $groupUuid = $this->createPermissionGroup('GESTOR EMPRESA', $tipoEmpresaUuid);

        DB::table('autorizacao.permissao_grupo_permissao')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_uuid' => $groupUuid,
            'permissao_uuid' => $permissionUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('autorizacao.usuario_permissao_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $groupUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->withToken($accessToken)
            ->getJson('/api/usuarios');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Você não tem permissão para acessar este recurso.',
                'base' => 'USUARIOS',
                'metodo' => 'GET',
            ]);
    }

    private function createUser(): User
    {
        $uuid = (string) Str::uuid();

        DB::table('auth.usuario')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => null,
            'cpf' => (string) random_int(10000000000, 99999999999),
            'senha' => Hash::make('Senha@123'),
            'email' => sprintf('user.%s@example.com', Str::lower(Str::random(8))),
            'nome' => 'Usuario Teste',
            'ativo' => true,
        ]);

        return User::where('uuid', $uuid)->firstOrFail();
    }

    private function createRoutePermission(string $base, string $metodo): string
    {
        $uuid = (string) Str::uuid();

        DB::table('autorizacao.permissao')->insert([
            'uuid' => $uuid,
            'base' => $base,
            'metodo' => $metodo,
            'campo' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createPermissionGroup(string $nome, ?string $tipoPessoaPermitidoUuid = null): string
    {
        $uuid = (string) Str::uuid();

        DB::table('autorizacao.permissao_grupo')->insert([
            'uuid' => $uuid,
            'grupo_nome' => $nome,
            'tipo_pessoa_permitido_uuid' => $tipoPessoaPermitidoUuid,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createUserWithContext(string $contextoTipoPessoa): array
    {
        $user = $this->createUser();
        $grupoUuid = $this->createGrupoEmpresarial('GRUPO CONTEXTO', $contextoTipoPessoa);
        $pessoaUuid = $this->createPessoa('PESSOA CONTEXTO', $contextoTipoPessoa);

        $this->linkUserToGrupo($user->uuid, $grupoUuid);
        $this->linkPessoaToGrupo($grupoUuid, $pessoaUuid);

        $tokens = app(AuthTokenService::class)->issueTokenPair($user, [
            'contexto_tipo_pessoa' => $contextoTipoPessoa,
            'contexto_pessoa_uuid' => $pessoaUuid,
        ]);

        return [
            $user,
            $this->tokenValue($tokens['cookies'], (string) config('auth.cookie.access_name', 'access_token')),
        ];
    }

    private function createGrupoEmpresarial(string $nome, string $contextoTipoPessoa): string
    {
        $grupoUuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $grupoUuid,
            'nome' => $nome,
            'tipo_pessoa_permitido_uuid' => $this->tipoPessoaPermitidoUuid($contextoTipoPessoa),
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $grupoUuid;
    }

    private function createPessoa(string $nome, string $contextoTipoPessoa): string
    {
        $uuid = (string) Str::uuid();
        $cpfCnpj = $contextoTipoPessoa === 'posto'
            ? '12345678000100'
            : ($contextoTipoPessoa === 'transportadora' ? '12345678000101' : '12345678000102');

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'pf_pj' => 'PJ',
            'nome' => $nome,
            'cpf_cnpj' => $cpfCnpj,
            $contextoTipoPessoa => true,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function linkUserToGrupo(string $userUuid, string $grupoUuid): void
    {
        DB::table('autorizacao.usuario_empresarial_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $userUuid,
            'grupo_empresarial_uuid' => $grupoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function linkPessoaToGrupo(string $grupoUuid, string $pessoaUuid): void
    {
        DB::table('autorizacao.grupo_empresarial')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_empresarial_uuid' => $grupoUuid,
            'pessoa_uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function tipoPessoaPermitidoUuid(string $tipo): string
    {
        return (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', $tipo)
            ->value('uuid');
    }

    /**
     * @param  array<int, \Symfony\Component\HttpFoundation\Cookie>  $cookies
     */
    private function tokenValue(array $cookies, string $cookieName): string
    {
        foreach ($cookies as $cookie) {
            if ($cookie->getName() === $cookieName) {
                return (string) $cookie->getValue();
            }
        }

        $this->fail("Cookie {$cookieName} não encontrada.");
    }
}
