<?php

namespace Tests\Feature\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use App\Services\Auth\AuthTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PermissaoGrupoNivelAcessoTest extends TestCase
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

    public function test_index_and_select_filter_groups_by_context_and_nivel_acesso(): void
    {
        $user = $this->createUser();
        $this->createPermissionGroupForUser($user, 2);
        $tokens = $this->issueTokens($user, 'posto');

        $this->createGroup('GRUPO GLOBAL BASE', null, 1);
        $this->createGroup('GRUPO GLOBAL SUPERIOR', null, 5);
        $this->createGroup('GRUPO POSTO BASE', $this->tipoPessoaPermitidoUuid('posto'), 1);
        $this->createGroup('GRUPO EMPRESA BASE', $this->tipoPessoaPermitidoUuid('empresa'), 1);

        $response = $this->withToken($tokens['access_token'])
            ->getJson('/api/autorizacao/grupos-permissoes');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['grupo_nome' => 'GRUPO CONTROLE'])
            ->assertJsonFragment(['grupo_nome' => 'GRUPO GLOBAL BASE'])
            ->assertJsonFragment(['grupo_nome' => 'GRUPO POSTO BASE'])
            ->assertJsonMissing(['grupo_nome' => 'GRUPO GLOBAL SUPERIOR'])
            ->assertJsonMissing(['grupo_nome' => 'GRUPO EMPRESA BASE']);

        $selectResponse = $this->withToken($tokens['access_token'])
            ->getJson('/api/autorizacao/grupos-permissoes/select');

        $selectResponse->assertOk()
            ->assertJsonCount(3)
            ->assertJsonFragment(['label' => 'GRUPO CONTROLE'])
            ->assertJsonFragment(['label' => 'GRUPO GLOBAL BASE'])
            ->assertJsonFragment(['label' => 'GRUPO POSTO BASE'])
            ->assertJsonMissing(['label' => 'GRUPO GLOBAL SUPERIOR'])
            ->assertJsonMissing(['label' => 'GRUPO EMPRESA BASE']);
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Senha@123'),
            'email' => sprintf('user.%s@example.com', Str::lower(Str::random(8))),
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);
    }

    private function createPermissionGroupForUser(User $user, int $nivelAcesso): string
    {
        $groupUuid = (string) Str::uuid();

        DB::table('autorizacao.permissao_grupo')->insert([
            'uuid' => $groupUuid,
            'grupo_nome' => 'GRUPO CONTROLE',
            'nivel_acesso' => $nivelAcesso,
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

        return $groupUuid;
    }

    private function issueTokens(User $user, string $contextoTipoPessoa): array
    {
        $result = app(AuthTokenService::class)->issueTokenPair($user, [
            'contexto_tipo_pessoa' => $contextoTipoPessoa,
            'contexto_pessoa_uuid' => (string) Str::uuid(),
        ]);

        return [
            'access_token' => $this->tokenValue($result['cookies'], (string) config('auth.cookie.access_name', 'access_token')),
        ];
    }

    private function createGroup(string $nome, ?string $tipoPessoaPermitidoUuid = null, int $nivelAcesso = 1): PermissaoGrupo
    {
        return PermissaoGrupo::create([
            'grupo_nome' => $nome,
            'tipo_pessoa_permitido_uuid' => $tipoPessoaPermitidoUuid,
            'nivel_acesso' => $nivelAcesso,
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
