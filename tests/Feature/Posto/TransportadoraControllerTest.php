<?php

namespace Tests\Feature\Posto;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransportadoraControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_returns_transportadora_summary(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TESTE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TESTE', true);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/transportadoras/'.$transportadora['cpf_cnpj']);

        $response->assertOk()
            ->assertJsonPath('data.transportadora_uuid', $transportadora['pessoa_uuid'])
            ->assertJsonPath('data.razao_social_transportadora', 'TRANSPORTADORA TESTE')
            ->assertJsonPath('data.cnpj_transportadora', $transportadora['cpf_cnpj'])
            ->assertJsonPath('data.status_atividade', 'A')
            ->assertJsonPath('data.limite', null)
            ->assertJsonPath('data.validacao', null)
            ->assertJsonPath('data.saldo_disponivel', null);
    }

    public function test_show_returns_not_found_when_transportadora_does_not_exist(): void
    {
        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TESTE');

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->getJson('/api/posto/transportadoras/00000000000000');

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Transportadora nao encontrada.');
    }

    public function test_route_uses_sanctum_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/posto/transportadoras/00000000000000', 'GET')
        );

        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => preg_replace('/\D/', '', (string) fake()->unique()->numerify('111444777##')),
            'senha' => Hash::make('Senha@123'),
            'email' => fake()->unique()->safeEmail(),
            'nome' => 'Usuario Posto',
            'status' => true,
        ]);
    }

    private function createPosto(string $nome): array
    {
        $pessoa = Pessoa::factory()->posto()->create([
            'nome' => $nome,
            'ativo' => true,
        ]);

        $empresaUuid = (string) Str::uuid();

        Empresa::create([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoa->uuid,
            'ativo' => true,
        ]);

        return [
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoa->uuid,
            'cpf_cnpj' => (string) DB::table('crm.pessoa')->where('uuid', $pessoa->uuid)->value('cpf_cnpj'),
        ];
    }

    private function createTransportadora(string $nome, bool $ativo = true): array
    {
        $pessoa = Pessoa::factory()->pessoaJuridica()->transportadora()->create([
            'nome' => $nome,
            'ativo' => $ativo,
        ]);

        return [
            'uuid' => (string) DB::table('crm.transportadora')->where('pessoa_uuid', $pessoa->uuid)->value('uuid'),
            'pessoa_uuid' => $pessoa->uuid,
            'cpf_cnpj' => (string) DB::table('crm.pessoa')->where('uuid', $pessoa->uuid)->value('cpf_cnpj'),
        ];
    }

    private function userWithContext(User $user, array $contexto): User
    {
        $token = $user->createToken('access_token', ['access'])->accessToken;

        $token->forceFill([
            'contexto_tipo_pessoa' => $contexto['contexto_tipo_pessoa'] ?? null,
            'contexto_pessoa_uuid' => $contexto['contexto_pessoa_uuid'] ?? null,
        ])->save();

        return $user->withAccessToken($token);
    }

    private function createAuthContextForPosto(string $userUuid, string $pessoaUuid): void
    {
        $grupoTipoUuid = (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'posto')
            ->value('uuid');

        $grupoUuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $grupoUuid,
            'nome' => 'Grupo Posto Teste',
            'tipo_pessoa_permitido_uuid' => $grupoTipoUuid,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        DB::table('autorizacao.usuario_empresarial_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $userUuid,
            'grupo_empresarial_uuid' => $grupoUuid,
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
    }
}
