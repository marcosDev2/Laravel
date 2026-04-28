<?php

namespace Tests\Feature\Lancamento\Ciot;

use App\Models\Lancamento\IntegracaoAcesso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Lancamento\Ciot\Concerns\CreatesCiotDomainData;
use Tests\TestCase;

class IntegracaoAcessoControllerTest extends TestCase
{
    use CreatesCiotDomainData;
    use RefreshDatabase;

    public function test_store_creates_access_with_emitentes_and_product(): void
    {
        $user = $this->createUser();
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $emitente = $this->createEmpresa('EMITENTE TOKEN', '10280806000134');
        $produtoUuid = $this->createProdutoCiot();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/integracao-acessos', [
                'pessoa_uuid' => $transportadora['uuid'],
                'produto_codigo' => 'ciot',
                'parametros' => [
                    'contratante_rntrc' => '12345678',
                ],
                'ativo' => true,
                'emitente_uuids' => [$emitente['pessoa_uuid']],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.pessoa_uuid', $transportadora['uuid'])
            ->assertJsonPath('data.transportadora_uuid', $transportadora['uuid'])
            ->assertJsonPath('data.produto_uuid', $produtoUuid)
            ->assertJsonPath('data.produto_codigo', 'CIOT')
            ->assertJsonPath('data.produto_nome', 'CIOT')
            ->assertJsonPath('data.parametros.contratante_rntrc', '12345678')
            ->assertJsonPath('data.emitentes.0.pessoa_uuid', $emitente['pessoa_uuid'])
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.abilities.0', 'lancamento.ciot.store');

        $this->assertNotEmpty($response->json('data.access_token'));

        $acessoUuid = $response->json('data.uuid');

        $this->assertDatabaseHas('lancamento.integracao_acesso', [
            'uuid' => $acessoUuid,
            'pessoa_uuid' => $transportadora['uuid'],
            'produto_uuid' => $produtoUuid,
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('lancamento.integracao_acesso_emitente', [
            'integracao_acesso_uuid' => $acessoUuid,
            'pessoa_uuid' => $emitente['pessoa_uuid'],
        ]);

        $tokenCount = DB::table('auth.personal_access_tokens')
            ->where('tokenable_type', IntegracaoAcesso::class)
            ->where('tokenable_id', $acessoUuid)
            ->count();

        $this->assertSame(1, $tokenCount);
    }

    public function test_store_rejects_duplicate_transportadora_and_produto(): void
    {
        $user = $this->createUser('acesso-duplicado@example.com');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $emitente = $this->createEmpresa('EMITENTE TOKEN', '10280806000134');
        $produtoUuid = $this->createProdutoCiot();

        $this->createIntegracaoAcesso($transportadora['uuid'], $produtoUuid, [$emitente['pessoa_uuid']]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/integracao-acessos', [
                'pessoa_uuid' => $transportadora['uuid'],
                'produto_codigo' => 'CIOT',
                'parametros' => [
                    'contratante_rntrc' => '12345678',
                ],
                'emitente_uuids' => [$emitente['pessoa_uuid']],
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe acesso de integracao para a transportadora e produto informados.');
    }

    public function test_store_rejects_more_than_one_emitente_for_same_access(): void
    {
        $user = $this->createUser('acesso-emitentes@example.com');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $emitenteA = $this->createEmpresa('EMITENTE A', '10280806000134');
        $emitenteB = $this->createEmpresa('EMITENTE B', '33759036000102');
        $this->createProdutoCiot();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/integracao-acessos', [
                'pessoa_uuid' => $transportadora['uuid'],
                'produto_codigo' => 'CIOT',
                'parametros' => [
                    'contratante_rntrc' => '12345678',
                ],
                'emitente_uuids' => [$emitenteA['pessoa_uuid'], $emitenteB['pessoa_uuid']],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['emitente_uuids'])
            ->assertJsonPath('errors.emitente_uuids.0', 'Somente um emitente e permitido por produto e transportadora.');
    }

    public function test_store_accepts_transportadora_uuid_as_legacy_alias(): void
    {
        $user = $this->createUser('acesso-alias@example.com');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $emitente = $this->createEmpresa('EMITENTE TOKEN', '10280806000134');
        $this->createProdutoCiot();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/integracao-acessos', [
                'transportadora_uuid' => $transportadora['uuid'],
                'produto_codigo' => 'CIOT',
                'parametros' => [
                    'contratante_rntrc' => '12345678',
                ],
                'emitente_uuids' => [$emitente['pessoa_uuid']],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.pessoa_uuid', $transportadora['uuid']);
    }

    public function test_show_does_not_return_plain_token(): void
    {
        $user = $this->createUser('acesso-show@example.com');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $emitente = $this->createEmpresa('EMITENTE TOKEN', '10280806000134');
        $produtoUuid = $this->createProdutoCiot();
        $acesso = $this->createIntegracaoAcesso($transportadora['uuid'], $produtoUuid, [$emitente['pessoa_uuid']]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/lancamento/integracao-acessos/{$acesso['uuid']}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $acesso['uuid'])
            ->assertJsonPath('data.produto_codigo', 'CIOT')
            ->assertJsonMissingPath('data.access_token');
    }

    public function test_update_updates_emitentes_parametros_and_ativo(): void
    {
        $user = $this->createUser('acesso-update@example.com');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $emitenteA = $this->createEmpresa('EMITENTE A', '10280806000134');
        $emitenteB = $this->createEmpresa('EMITENTE B', '33759036000102');
        $produtoUuid = $this->createProdutoCiot();
        $acesso = $this->createIntegracaoAcesso($transportadora['uuid'], $produtoUuid, [$emitenteA['pessoa_uuid']]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/lancamento/integracao-acessos/{$acesso['uuid']}", [
                'ativo' => false,
                'parametros' => [
                    'contratante_rntrc' => '87654321',
                ],
                'emitente_uuids' => [$emitenteB['pessoa_uuid']],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.parametros.contratante_rntrc', '87654321')
            ->assertJsonPath('data.emitentes.0.pessoa_uuid', $emitenteB['pessoa_uuid']);

        $this->assertDatabaseMissing('lancamento.integracao_acesso_emitente', [
            'integracao_acesso_uuid' => $acesso['uuid'],
            'pessoa_uuid' => $emitenteA['pessoa_uuid'],
        ]);
    }

    public function test_update_rejects_more_than_one_emitente_for_same_access(): void
    {
        $user = $this->createUser('acesso-update-emitentes@example.com');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $emitenteA = $this->createEmpresa('EMITENTE A', '10280806000134');
        $emitenteB = $this->createEmpresa('EMITENTE B', '33759036000102');
        $emitenteC = $this->createEmpresa('EMITENTE C', '45678912000188');
        $produtoUuid = $this->createProdutoCiot();
        $acesso = $this->createIntegracaoAcesso($transportadora['uuid'], $produtoUuid, [$emitenteA['pessoa_uuid']]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/lancamento/integracao-acessos/{$acesso['uuid']}", [
                'emitente_uuids' => [$emitenteB['pessoa_uuid'], $emitenteC['pessoa_uuid']],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['emitente_uuids'])
            ->assertJsonPath('errors.emitente_uuids.0', 'Somente um emitente e permitido por produto e transportadora.');
    }

    public function test_generate_token_rotates_previous_token_and_returns_plain_text_once(): void
    {
        $user = $this->createUser('acesso-token@example.com');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $emitente = $this->createEmpresa('EMITENTE TOKEN', '10280806000134');
        $produtoUuid = $this->createProdutoCiot();
        $acesso = $this->createIntegracaoAcesso($transportadora['uuid'], $produtoUuid, [$emitente['pessoa_uuid']]);

        $firstResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/lancamento/integracao-acessos/{$acesso['uuid']}/gerar-token");

        $firstResponse->assertCreated()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.integracao_acesso_uuid', $acesso['uuid'])
            ->assertJsonPath('data.produto_codigo', 'CIOT')
            ->assertJsonPath('data.abilities.0', 'lancamento.ciot.store');

        $this->assertNotEmpty($firstResponse->json('data.access_token'));

        $secondResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/lancamento/integracao-acessos/{$acesso['uuid']}/gerar-token");

        $secondResponse->assertCreated()
            ->assertJsonPath('data.abilities.0', 'lancamento.ciot.store');

        $tokenCount = DB::table('auth.personal_access_tokens')
            ->where('tokenable_type', IntegracaoAcesso::class)
            ->where('tokenable_id', $acesso['uuid'])
            ->count();

        $this->assertSame(1, $tokenCount);

        $showResponse = $this->actingAs($user, 'sanctum')
            ->getJson("/api/lancamento/integracao-acessos/{$acesso['uuid']}");

        $showResponse->assertOk()
            ->assertJsonMissingPath('data.access_token');
    }

    public function test_destroy_deactivates_access_and_revokes_tokens(): void
    {
        $user = $this->createUser('acesso-delete@example.com');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $emitente = $this->createEmpresa('EMITENTE TOKEN', '10280806000134');
        $produtoUuid = $this->createProdutoCiot();
        $acesso = $this->createIntegracaoAcesso($transportadora['uuid'], $produtoUuid, [$emitente['pessoa_uuid']]);
        $this->issueIntegracaoToken($acesso['uuid']);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/lancamento/integracao-acessos/{$acesso['uuid']}");

        $response->assertNoContent();

        $this->assertDatabaseHas('lancamento.integracao_acesso', [
            'uuid' => $acesso['uuid'],
            'ativo' => false,
        ]);

        $tokenCount = DB::table('auth.personal_access_tokens')
            ->where('tokenable_type', IntegracaoAcesso::class)
            ->where('tokenable_id', $acesso['uuid'])
            ->count();

        $this->assertSame(0, $tokenCount);
    }
}
