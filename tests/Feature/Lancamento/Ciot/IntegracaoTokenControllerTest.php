<?php

namespace Tests\Feature\Lancamento\Ciot;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Lancamento\Ciot\Concerns\CreatesCiotDomainData;
use Tests\TestCase;

class IntegracaoTokenControllerTest extends TestCase
{
    use CreatesCiotDomainData;
    use RefreshDatabase;

    public function test_store_creates_token_with_products_and_created_by(): void
    {
        $user = $this->createUser();
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $tms = $this->createTms();
        $produtoCiot = $this->createProdutoCiot();
        $produtoOutro = $this->createProduto('OUTRO', 'OUTRO');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/integracao-tokens', [
                'pessoa_uuid_transportadora' => $transportadora['uuid'],
                'tms_uuid' => $tms['uuid'],
                'produto_uuids' => [$produtoCiot, $produtoOutro],
                'ativo' => true,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.pessoa_uuid_transportadora', $transportadora['uuid'])
            ->assertJsonPath('data.tms_uuid', $tms['uuid'])
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.created_by', $user->uuid)
            ->assertJsonMissingPath('data.token_hash')
            ->assertJsonFragment(['uuid' => $produtoCiot])
            ->assertJsonFragment(['uuid' => $produtoOutro]);

        $plainTextToken = $response->json('data.access_token');
        $tokenUuid = $response->json('data.uuid');

        $this->assertNotEmpty($plainTextToken);
        $this->assertDatabaseHas('lancamento.integracao_tokens', [
            'uuid' => $tokenUuid,
            'pessoa_uuid_transportadora' => $transportadora['uuid'],
            'tms_uuid' => $tms['uuid'],
            'token_hash' => hash('sha256', $plainTextToken),
            'token_prefix' => substr($plainTextToken, 0, 12),
            'ativo' => true,
            'created_by' => $user->uuid,
        ]);

        $this->assertDatabaseMissing('lancamento.integracao_tokens', [
            'token_hash' => $plainTextToken,
        ]);

        $this->assertDatabaseHas('lancamento.integracao_token_produtos', [
            'integracao_token_uuid' => $tokenUuid,
            'produto_uuid' => $produtoCiot,
        ]);

        $showResponse = $this->actingAs($user, 'sanctum')
            ->getJson("/api/lancamento/integracao-tokens/{$tokenUuid}");

        $showResponse->assertOk()
            ->assertJsonMissingPath('data.access_token')
            ->assertJsonMissingPath('data.token_hash');
    }

    public function test_destroy_invalidates_token_with_audit_fields(): void
    {
        $creator = $this->createUser('creator@example.com');
        $invalidator = $this->createUser('invalidator@example.com');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $tms = $this->createTms();
        $produtoCiot = $this->createProdutoCiot();
        $token = $this->issueCentralIntegracaoToken(
            $transportadora['uuid'],
            $tms['uuid'],
            [$produtoCiot],
            createdBy: $creator->uuid,
        );

        $response = $this->actingAs($invalidator, 'sanctum')
            ->deleteJson("/api/lancamento/integracao-tokens/{$token['uuid']}");

        $response->assertNoContent();

        $row = DB::table('lancamento.integracao_tokens')
            ->where('uuid', $token['uuid'])
            ->first();

        $this->assertFalse((bool) $row->ativo);
        $this->assertSame($invalidator->uuid, $row->invalidated_by);
        $this->assertNotNull($row->invalidated_at);
    }

    public function test_multiple_active_tokens_are_allowed_for_same_transportadora_and_tms(): void
    {
        $user = $this->createUser();
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $tms = $this->createTms();
        $produtoCiot = $this->createProdutoCiot();

        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/lancamento/integracao-tokens', [
                    'pessoa_uuid_transportadora' => $transportadora['uuid'],
                    'tms_uuid' => $tms['uuid'],
                    'produto_uuids' => [$produtoCiot],
                    'ativo' => true,
                ])
                ->assertCreated();
        }

        $count = DB::table('lancamento.integracao_tokens')
            ->where('pessoa_uuid_transportadora', $transportadora['uuid'])
            ->where('tms_uuid', $tms['uuid'])
            ->where('ativo', true)
            ->count();

        $this->assertSame(2, $count);
    }

    public function test_store_returns_descriptive_request_validation_errors(): void
    {
        $user = $this->createUser('token-validacao@example.com');
        $transportadoraInativa = $this->createTransportadora('TRANSPORTADORA INATIVA', '10280806000199', '12345678', ativoPessoa: false);
        $this->createTms();
        $produtoCiot = $this->createProdutoCiot();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/integracao-tokens', [
                'pessoa_uuid_transportadora' => $transportadoraInativa['uuid'],
                'tms_uuid' => 'tms-invalido',
                'produto_uuids' => [$produtoCiot, $produtoCiot],
                'ativo' => 'sim',
            ]);

        $errors = $response->json('errors');

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'pessoa_uuid_transportadora',
                'tms_uuid',
                'produto_uuids.1',
                'ativo',
            ])
            ->assertJsonPath('errors.pessoa_uuid_transportadora.0', 'A transportadora informada deve estar ativa.')
            ->assertJsonPath('errors.tms_uuid.0', 'O TMS informado deve ser um UUID valido.')
            ->assertJsonPath('errors.ativo.0', 'O campo ativo deve ser verdadeiro ou falso.');

        $this->assertContains('Nao e permitido repetir o mesmo produto na lista.', $errors['produto_uuids.1'] ?? []);
    }

    public function test_external_token_cannot_manage_integration_tokens(): void
    {
        $this->withMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            'auth:sanctum',
        ]);

        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $tms = $this->createTms();
        $produtoCiot = $this->createProdutoCiot();
        $token = $this->issueCentralIntegracaoToken($transportadora['uuid'], $tms['uuid'], [$produtoCiot]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->getJson('/api/lancamento/integracao-tokens');

        $response->assertUnauthorized();
    }
}
