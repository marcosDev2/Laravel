<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\PersonalAccessToken;
use App\Models\User;
use App\Http\Middleware\RequireAuthContext;
use App\Services\Auth\AuthTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

class AuthContextFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
    }

    public function test_login_auto_selects_context_when_only_one_option_exists(): void
    {
        $user = $this->createUser();
        $grupoUuid = $this->createGrupoEmpresarial('Empresas internas', 'empresa');
        $pessoaUuid = $this->createPessoa('Cooperativa Azul', [
            'empresa' => true,
            'cpf_cnpj' => '00111222000199',
            'nome_fantasia' => 'Cooperativa Azul Posto',
        ]);

        $this->linkUserToGrupo($user->uuid, $grupoUuid);
        $this->linkPessoaToGrupo($grupoUuid, $pessoaUuid);

        $response = $this->postJson('/api/auth/login', [
            'cpf' => $user->cpf,
            'password' => 'Senha@123',
        ]);

        $response->assertOk()
            ->assertJsonPath('contexto_login.contexto_pendente', false)
            ->assertJsonPath('contexto_login.contexto_tipo_pessoa', 'empresa')
            ->assertJsonPath('contexto_login.contexto_pessoa_uuid', $pessoaUuid)
            ->assertJsonPath('contexto_login.opcoes_disponiveis.grupos.0.pessoas.0.nome', 'Cooperativa Azul Posto')
            ->assertJsonPath('contexto_login.contexto_pessoa.nome_fantasia', 'Cooperativa Azul Posto')
            ->assertJsonPath('contexto_login.opcoes_disponiveis.total_opcoes', 1)
            ->assertCookie($this->accessCookieName())
            ->assertCookie($this->refreshCookieName());

        $this->assertDatabaseCount('auth.personal_access_tokens', 2);
        $this->assertDatabaseHas('auth.personal_access_tokens', [
            'tokenable_id' => $user->uuid,
            'contexto_tipo_pessoa' => 'empresa',
            'contexto_pessoa_uuid' => $pessoaUuid,
        ]);
    }

    public function test_login_keeps_context_pending_when_multiple_options_exist(): void
    {
        $user = $this->createUser();
        $grupoUuid = $this->createGrupoEmpresarial('Transportadoras', 'transportadora');
        $primeiraPessoa = $this->createPessoa('Transportadora Norte', ['transportadora' => true]);
        $segundaPessoa = $this->createPessoa('Transportadora Sul', ['transportadora' => true]);

        $this->linkUserToGrupo($user->uuid, $grupoUuid);
        $this->linkPessoaToGrupo($grupoUuid, $primeiraPessoa);
        $this->linkPessoaToGrupo($grupoUuid, $segundaPessoa);

        $response = $this->postJson('/api/auth/login', [
            'cpf' => $user->cpf,
            'password' => 'Senha@123',
        ]);

        $response->assertOk()
            ->assertJsonPath('contexto_login.contexto_pendente', true)
            ->assertJsonPath('contexto_login.contexto_tipo_pessoa', null)
            ->assertJsonPath('contexto_login.contexto_pessoa_uuid', null)
            ->assertJsonPath('contexto_login.opcoes_disponiveis.total_opcoes', 2);

        $this->assertDatabaseHas('auth.personal_access_tokens', [
            'tokenable_id' => $user->uuid,
            'contexto_tipo_pessoa' => null,
            'contexto_pessoa_uuid' => null,
        ]);
    }

    public function test_contextos_disponiveis_groups_options_and_repeats_same_person_in_distinct_groups(): void
    {
        $user = $this->createUser();
        $grupoEmpresa = $this->createGrupoEmpresarial('Internas', 'empresa');
        $grupoTransportadora = $this->createGrupoEmpresarial('Transportadoras', 'transportadora');
        $pessoaUuid = $this->createPessoa('Operadora Mista', [
            'empresa' => true,
            'transportadora' => true,
            'cpf_cnpj' => '00999888000177',
        ]);

        $this->linkUserToGrupo($user->uuid, $grupoEmpresa);
        $this->linkUserToGrupo($user->uuid, $grupoTransportadora);
        $this->linkPessoaToGrupo($grupoEmpresa, $pessoaUuid);
        $this->linkPessoaToGrupo($grupoTransportadora, $pessoaUuid);

        $tokens = $this->issueTokens($user);

        $response = $this->withHeader('Authorization', 'Bearer '.$tokens['access_token'])
            ->getJson('/api/auth/contextos-disponiveis');

        $response->assertOk()
            ->assertJsonPath('total_opcoes', 2)
            ->assertJsonCount(2, 'grupos')
            ->assertJsonPath('grupos.0.pessoas.0.pessoa_uuid', $pessoaUuid)
            ->assertJsonPath('grupos.1.pessoas.0.pessoa_uuid', $pessoaUuid);
    }

    public function test_contexto_ativo_rotates_tokens_and_persists_selected_context(): void
    {
        $user = $this->createUser();
        $grupoUuid = $this->createGrupoEmpresarial('Postos', 'posto');
        $pessoaUuid = $this->createPessoa('Posto Central', [
            'posto' => true,
            'cpf_cnpj' => '11222333000144',
        ]);

        $this->linkUserToGrupo($user->uuid, $grupoUuid);
        $this->linkPessoaToGrupo($grupoUuid, $pessoaUuid);

        $tokens = $this->issueTokens($user);

        $response = $this->withHeader('Authorization', 'Bearer '.$tokens['access_token'])
            ->withCookie($this->refreshCookieName(), $tokens['refresh_token'])
            ->postJson('/api/auth/contexto-ativo', [
                'grupo_uuid' => $grupoUuid,
                'pessoa_uuid' => $pessoaUuid,
            ]);

        $response->assertOk()
            ->assertJsonPath('contexto_login.contexto_pendente', false)
            ->assertJsonPath('contexto_login.contexto_tipo_pessoa', 'posto')
            ->assertJsonPath('contexto_login.contexto_pessoa_uuid', $pessoaUuid);

        $this->assertDatabaseHas('auth.personal_access_tokens', [
            'tokenable_id' => $user->uuid,
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $pessoaUuid,
        ]);
    }

    public function test_refresh_preserves_valid_context(): void
    {
        $user = $this->createUser();
        $grupoUuid = $this->createGrupoEmpresarial('Transportadoras', 'transportadora');
        $pessoaUuid = $this->createPessoa('Transportadora Preservada', [
            'transportadora' => true,
        ]);

        $this->linkUserToGrupo($user->uuid, $grupoUuid);
        $this->linkPessoaToGrupo($grupoUuid, $pessoaUuid);

        $tokens = $this->issueTokens($user, [
            'contexto_tipo_pessoa' => 'transportadora',
            'contexto_pessoa_uuid' => $pessoaUuid,
        ]);

        $response = $this->withHeader('Cookie', $this->refreshCookieName().'='.$tokens['refresh_token'])
            ->postJson('/api/auth/refresh');

        $response->assertOk()
            ->assertJsonPath('contexto_login.contexto_pendente', false)
            ->assertJsonPath('contexto_login.contexto_tipo_pessoa', 'transportadora')
            ->assertJsonPath('contexto_login.contexto_pessoa_uuid', $pessoaUuid);
    }

    public function test_refresh_fails_when_context_is_no_longer_available(): void
    {
        $user = $this->createUser();
        $grupoUuid = $this->createGrupoEmpresarial('Empresas', 'empresa');
        $pessoaUuid = $this->createPessoa('Empresa Bloqueada', ['empresa' => true]);

        $this->linkUserToGrupo($user->uuid, $grupoUuid);
        $this->linkPessoaToGrupo($grupoUuid, $pessoaUuid);

        $tokens = $this->issueTokens($user, [
            'contexto_tipo_pessoa' => 'empresa',
            'contexto_pessoa_uuid' => $pessoaUuid,
        ]);

        DB::table('autorizacao.pessoa_juridica_negada')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'pessoa_uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->withHeader('Cookie', $this->refreshCookieName().'='.$tokens['refresh_token'])
            ->postJson('/api/auth/refresh');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['contexto_login']);
    }

    public function test_operational_requests_require_active_context_but_auth_routes_remain_available(): void
    {
        $user = $this->createUser();
        $grupoUuid = $this->createGrupoEmpresarial('Internas', 'empresa');
        $pessoaUuid = $this->createPessoa('Interna Um', ['empresa' => true]);

        $this->linkUserToGrupo($user->uuid, $grupoUuid);
        $this->linkPessoaToGrupo($grupoUuid, $pessoaUuid);

        $tokens = $this->issueTokens($user);

        $meResponse = $this->withHeader('Authorization', 'Bearer '.$tokens['access_token'])
            ->getJson('/api/auth/me');

        $meResponse->assertOk()
            ->assertJsonPath('contexto_login.contexto_pendente', true);

        $blockedResponse = $this->invokeRequireAuthContext($user, $tokens['access_token']);

        $this->assertSame(403, $blockedResponse->getStatusCode());
        $this->assertSame([
            'message' => 'Selecione um contexto de acesso antes de continuar.',
            'contexto_pendente' => true,
        ], json_decode((string) $blockedResponse->getContent(), true));
    }

    public function test_mobile_login_does_not_require_context_when_multiple_options_exist(): void
    {
        $user = $this->createUser();
        $grupoUuid = $this->createGrupoEmpresarial('Transportadoras', 'transportadora');
        $primeiraPessoa = $this->createPessoa('Transportadora Norte', ['transportadora' => true]);
        $segundaPessoa = $this->createPessoa('Transportadora Sul', ['transportadora' => true]);

        $this->linkUserToGrupo($user->uuid, $grupoUuid);
        $this->linkPessoaToGrupo($grupoUuid, $primeiraPessoa);
        $this->linkPessoaToGrupo($grupoUuid, $segundaPessoa);

        $response = $this->postJson('/api/auth/login', [
            'cpf' => $user->cpf,
            'password' => 'Senha@123',
            'client_type' => 'mobile',
        ]);

        $response->assertOk()
            ->assertJsonPath('client_type', 'mobile')
            ->assertJsonPath('contexto_login.contexto_pendente', false)
            ->assertJsonPath('contexto_login.contexto_tipo_pessoa', null)
            ->assertJsonPath('contexto_login.contexto_pessoa_uuid', null)
            ->assertJsonPath('contexto_login.opcoes_disponiveis.total_opcoes', 0);

        $this->assertDatabaseHas('auth.personal_access_tokens', [
            'tokenable_id' => $user->uuid,
            'client_type' => 'mobile',
            'contexto_tipo_pessoa' => null,
            'contexto_pessoa_uuid' => null,
        ]);
    }

    public function test_mobile_token_can_access_route_without_context_requirement(): void
    {
        $user = $this->createUser();
        $grupoUuid = $this->createGrupoEmpresarial('Internas', 'empresa');
        $pessoaUuid = $this->createPessoa('Interna Um', ['empresa' => true]);

        $this->linkUserToGrupo($user->uuid, $grupoUuid);
        $this->linkPessoaToGrupo($grupoUuid, $pessoaUuid);

        $tokens = $this->issueTokens($user, null, PersonalAccessToken::CLIENT_TYPE_MOBILE);

        $response = $this->invokeRequireAuthContext($user, $tokens['access_token']);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['ok' => true], json_decode((string) $response->getContent(), true));
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => sprintf('user.%s@example.com', Str::lower(Str::random(8))),
            'nome' => 'Usuário Contexto',
            'status' => true,
        ]);
    }

    private function createGrupoEmpresarial(string $nome, string $tipo): string
    {
        $uuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'tipo_pessoa_permitido_uuid' => $this->tipoUuid($tipo),
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createPessoa(string $nome, array $attributes = []): string
    {
        $uuid = (string) Str::uuid();

        $pessoaData = array_merge([
            'uuid' => $uuid,
            'pf_pj' => 'PJ',
            'nome' => $nome,
            'cpf_cnpj' => preg_replace('/\D/', '', $attributes['cpf_cnpj'] ?? (string) random_int(10000000000000, 99999999999999)),
            'empresa' => false,
            'transportadora' => false,
            'posto' => false,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], array_diff_key($attributes, ['nome_fantasia' => true]));

        DB::table('crm.pessoa')->insert($pessoaData);

        if (($pessoaData['empresa'] ?? false) || ($pessoaData['posto'] ?? false)) {
            DB::table('crm.empresa')->insert([
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $uuid,
                'ativo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (isset($attributes['nome_fantasia'])) {
            DB::table('crm.juridica')->insert([
                'pessoa_uuid' => $uuid,
                'uuid' => (string) Str::uuid(),
                'nome_fantasia' => $attributes['nome_fantasia'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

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

    private function tipoUuid(string $tipo): string
    {
        return (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', $tipo)
            ->value('uuid');
    }

    private function issueTokens(
        User $user,
        ?array $contexto = null,
        string $clientType = PersonalAccessToken::CLIENT_TYPE_WEB,
    ): array
    {
        $result = app(AuthTokenService::class)->issueTokenPair($user, $contexto, [], $clientType);

        return [
            'access_token' => $this->cookieValue($result['cookies'], $this->accessCookieName()),
            'refresh_token' => $this->cookieValue($result['cookies'], $this->refreshCookieName()),
        ];
    }

    /**
     * @param  array<int, Cookie>  $cookies
     */
    private function cookieValue(array $cookies, string $cookieName): string
    {
        foreach ($cookies as $cookie) {
            if ($cookie->getName() === $cookieName) {
                return (string) $cookie->getValue();
            }
        }

        $this->fail("Cookie {$cookieName} não encontrada.");
    }

    private function accessCookieName(): string
    {
        return (string) config('auth.cookie.access_name', 'access_token');
    }

    private function invokeRequireAuthContext(User $user, string $accessToken): \Symfony\Component\HttpFoundation\Response
    {
        $request = Request::create('/api/recurso-operacional', 'GET');
        $request->headers->set('Authorization', 'Bearer '.$accessToken);
        $request->setUserResolver(static fn (): User => $user);

        return app(RequireAuthContext::class)->handle($request, static function () {
            return response()->json(['ok' => true]);
        });
    }

    private function refreshCookieName(): string
    {
        return (string) config('auth.cookie.refresh_name', 'refresh_token');
    }
}
