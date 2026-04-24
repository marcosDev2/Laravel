<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\PersonalAccessToken;
use App\Models\User;
use App\Services\Auth\AuthTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

class AuthSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
    }

    public function test_me_returns_authenticated_user_data(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'uuid',
                'cpf',
                'email',
                'nome',
                'permissoes',
                'permissao_design',
                'ativo',
            ])
            ->assertJson([
                'cpf' => '11144477735',
                'email' => 'teste@example.com',
                'nome' => 'Usuário Teste',
            ]);
    }

    public function test_me_can_update_own_profile_without_changing_cpf(): void
    {
        [$user, $tokens] = $this->createUserWithActiveContext();

        $response = $this->withHeader('Authorization', 'Bearer '.$tokens['access_token'])
            ->patchJson('/api/auth/me', [
                'nome' => 'Usuário Atualizado',
                'email' => 'novo@example.com',
                'cpf' => '99999999999',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('nome', 'Usuário Atualizado')
            ->assertJsonPath('email', 'novo@example.com')
            ->assertJsonPath('cpf', '11144477735');

        $this->assertDatabaseHas('auth.usuario', [
            'uuid' => $user->uuid,
            'nome' => 'Usuário Atualizado',
            'email' => 'novo@example.com',
            'cpf' => '11144477735',
        ]);
    }

    public function test_me_can_update_password(): void
    {
        [$user, $tokens] = $this->createUserWithActiveContext();

        $response = $this->withHeader('Authorization', 'Bearer '.$tokens['access_token'])
            ->putJson('/api/auth/me', [
                'current_password' => 'Senha@123',
                'password' => 'NovaSenha@123',
                'password_confirmation' => 'NovaSenha@123',
            ]);

        $response->assertStatus(200);

        $this->assertTrue(Hash::check('NovaSenha@123', $user->fresh()->senha));
    }

    public function test_me_cannot_update_password_with_wrong_current_password(): void
    {
        [$user, $tokens] = $this->createUserWithActiveContext();

        $response = $this->withHeader('Authorization', 'Bearer '.$tokens['access_token'])
            ->putJson('/api/auth/me', [
                'current_password' => 'SenhaErrada@123',
                'password' => 'NovaSenha@123',
                'password_confirmation' => 'NovaSenha@123',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);

        $this->assertTrue(Hash::check('Senha@123', $user->fresh()->senha));
    }

    public function test_me_returns_no_context_pending_for_mobile_token(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'mobile@example.com',
            'nome' => 'Usuário Mobile',
            'status' => true,
        ]);

        $result = app(AuthTokenService::class)->issueTokenPair(
            $user,
            null,
            [],
            PersonalAccessToken::CLIENT_TYPE_MOBILE,
        );

        $accessToken = $this->cookieValue($result['cookies'], $this->accessCookieName());

        $response = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('client_type', 'mobile')
            ->assertJsonPath('contexto_login.contexto_pendente', false)
            ->assertJsonPath('contexto_login.opcoes_disponiveis.total_opcoes', 0);
    }

    public function test_mobile_token_can_update_me_without_context(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'mobile-update@example.com',
            'nome' => 'Usuário Mobile',
            'status' => true,
        ]);

        $result = app(AuthTokenService::class)->issueTokenPair(
            $user,
            null,
            [],
            PersonalAccessToken::CLIENT_TYPE_MOBILE,
        );

        $accessToken = $this->cookieValue($result['cookies'], $this->accessCookieName());

        $response = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->patchJson('/api/auth/me', [
                'nome' => 'Usuário Mobile Atualizado',
                'email' => 'mobile-update-novo@example.com',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('nome', 'Usuário Mobile Atualizado')
            ->assertJsonPath('email', 'mobile-update-novo@example.com')
            ->assertJsonPath('client_type', 'mobile')
            ->assertJsonPath('contexto_login.contexto_pendente', false);
    }

    private function createUserWithActiveContext(): array
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $tipoUuid = $this->ensureTipoPessoaPermitido('empresa');
        $grupoUuid = (string) Str::uuid();
        $pessoaUuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $grupoUuid,
            'nome' => 'Grupo Teste',
            'tipo_pessoa_permitido_uuid' => $tipoUuid,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => 'Pessoa Teste',
            'cpf_cnpj' => '12345678000199',
            'empresa' => true,
            'transportadora' => false,
            'posto' => false,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('crm.empresa')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('autorizacao.grupo_empresarial')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_empresarial_uuid' => $grupoUuid,
            'pessoa_uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('autorizacao.usuario_empresarial_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_empresarial_uuid' => $grupoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = app(AuthTokenService::class)->issueTokenPair($user, [
            'contexto_tipo_pessoa' => 'empresa',
            'contexto_pessoa_uuid' => $pessoaUuid,
        ]);

        return [$user, [
            'access_token' => $this->cookieValue($result['cookies'], $this->accessCookieName()),
        ]];
    }

    private function ensureTipoPessoaPermitido(string $tipo): string
    {
        $uuid = DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', $tipo)
            ->value('uuid');

        if ($uuid) {
            return (string) $uuid;
        }

        $uuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
            'uuid' => $uuid,
            'tipo' => $tipo,
            'descricao' => 'Tipo de pessoa teste',
            'coluna_validacao' => 'empresa',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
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

    public function test_refresh_returns_unauthorized_without_refresh_token(): void
    {
        $response = $this->postJson('/api/auth/refresh');

        $response->assertStatus(401)
            ->assertJson(['message' => 'Refresh token não encontrado.']);
    }

    public function test_logout_deletes_all_user_tokens(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $user->createToken('token1', ['access']);
        $user->createToken('token2', ['access']);

        $this->assertDatabaseCount('auth.personal_access_tokens', 2);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Logout realizado com sucesso.']);

        $this->assertDatabaseMissing('auth.personal_access_tokens', [
            'tokenable_id' => $user->uuid,
        ]);
    }

    public function test_inactive_user_cannot_access_protected_routes(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => false,
        ]);

        $responseMe = $this->actingAs($user, 'sanctum')
            ->getJson('/api/auth/me');

        $responseMe->assertStatus(403)
            ->assertJsonPath('message', 'Usuário inativo.');

        $responseUsuarios = $this->actingAs($user, 'sanctum')
            ->getJson('/api/usuarios');

        $responseUsuarios->assertStatus(403)
            ->assertJsonPath('message', 'Usuário inativo.');
    }
}
