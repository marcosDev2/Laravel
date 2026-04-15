<?php

namespace Tests\Feature\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use App\Services\Auth\AuthTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PermissaoGrupoContextFilterTest extends TestCase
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

    public function test_index_filters_groups_by_current_context_tipo_pessoa(): void
    {
        $user = $this->createSuperAdmin();
        $tokens = $this->issueTokens($user, 'posto');

        $this->createGroup('GRUPO GLOBAL');
        $this->createGroup('GRUPO POSTO', $this->tipoPessoaPermitidoUuid('posto'));
        $this->createGroup('GRUPO EMPRESA', $this->tipoPessoaPermitidoUuid('empresa'));

        $response = $this->withToken($tokens['access_token'])
            ->getJson('/api/autorizacao/grupos-permissoes?contexto_tipo_pessoa=posto');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['grupo_nome' => 'ADMIN'])
            ->assertJsonFragment(['grupo_nome' => 'GRUPO GLOBAL'])
            ->assertJsonFragment(['grupo_nome' => 'GRUPO POSTO'])
            ->assertJsonPath('data.2.tipo_pessoa_permitido.tipo', 'posto')
            ->assertJsonMissing(['grupo_nome' => 'GRUPO EMPRESA']);
    }

    public function test_index_returns_all_groups_for_super_admin_without_context_filter(): void
    {
        $user = $this->createSuperAdmin();
        $tokens = $this->issueTokens($user, 'posto');

        $this->createGroup('GRUPO GLOBAL');
        $tipoPostoUuid = $this->tipoPessoaPermitidoUuid('posto');
        $this->createGroup('GRUPO POSTO', $tipoPostoUuid);
        $this->createGroup('GRUPO EMPRESA', $this->tipoPessoaPermitidoUuid('empresa'));

        $response = $this->withToken($tokens['access_token'])
            ->getJson('/api/autorizacao/grupos-permissoes');

        $response->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonFragment(['grupo_nome' => 'ADMIN'])
            ->assertJsonFragment(['grupo_nome' => 'GRUPO GLOBAL'])
            ->assertJsonFragment(['grupo_nome' => 'GRUPO POSTO'])
            ->assertJsonFragment(['grupo_nome' => 'GRUPO EMPRESA']);
    }

    public function test_select_filters_groups_by_current_context_tipo_pessoa(): void
    {
        $user = $this->createSuperAdmin();
        $tokens = $this->issueTokens($user, 'posto');

        $this->createGroup('GRUPO GLOBAL');
        $tipoPostoUuid = $this->tipoPessoaPermitidoUuid('posto');
        $this->createGroup('GRUPO POSTO', $tipoPostoUuid);
        $this->createGroup('GRUPO EMPRESA', $this->tipoPessoaPermitidoUuid('empresa'));

        $response = $this->withToken($tokens['access_token'])
            ->getJson('/api/autorizacao/grupos-permissoes/select?contexto_tipo_pessoa=posto');

        $response->assertOk()
            ->assertJsonCount(3)
            ->assertJsonFragment(['label' => 'ADMIN'])
            ->assertJsonFragment(['label' => 'GRUPO GLOBAL'])
            ->assertJsonFragment(['label' => 'GRUPO POSTO'])
            ->assertJsonFragment(['tipo_pessoa_permitido_uuid' => $tipoPostoUuid])
            ->assertJsonFragment(['tipo_pessoa_permitido_tipo' => 'posto'])
            ->assertJsonMissing(['label' => 'GRUPO EMPRESA']);
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => bcrypt('Senha@123'),
            'email' => 'teste@example.com',
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);
    }

    private function createSuperAdmin(): User
    {
        $user = $this->createUser();
        $group = PermissaoGrupo::create([
            'grupo_nome' => 'ADMIN',
            'nivel_acesso' => 3,
        ]);

        $user->gruposPermissao()->sync([$group->uuid]);

        return $user;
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

    private function createGroup(string $nome, ?string $tipoPessoaPermitidoUuid = null): PermissaoGrupo
    {
        return PermissaoGrupo::create([
            'grupo_nome' => $nome,
            'tipo_pessoa_permitido_uuid' => $tipoPessoaPermitidoUuid,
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
