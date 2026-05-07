<?php

namespace Tests\Feature\Lancamento\Ciot;

use App\Http\Middleware\RequireAuthContext;
use App\Models\User;
use App\Services\WhatsApp\EstornoTokenNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Lancamento\Ciot\Concerns\CreatesCiotDomainData;
use Tests\TestCase;

class EstornoTokenControllerTest extends TestCase
{
    use CreatesCiotDomainData;
    use RefreshDatabase;

    public function test_store_generates_token_and_sends_whatsapp(): void
    {
        Carbon::setTestNow('2026-05-07 15:00:00');
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        $sentToken = null;

        Http::fake(function ($request) use (&$sentToken) {
            if (str_contains($request->url(), 'sendMessageRequestEstorno')) {
                $sentToken = $request['token'];
            }

            return Http::response(['ok' => true], 200);
        });

        [$user, $posto, $operacaoUuid] = $this->createCiotOperacaoScenario();

        $response = $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($this->userWithContext($user, [
                'contexto_tipo_pessoa' => 'posto',
                'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
            ]), 'sanctum')->postJson('/api/lancamento/estorno/token', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Token gerado!');

        $this->assertNotNull($sentToken);
        $this->assertDatabaseHas('lancamento.estorno_tokens', [
            'operacao_uuid' => $operacaoUuid,
            'produto_codigo' => 'CIOT',
            'posto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);
    }

    public function test_store_blocks_regeneration_within_five_minutes(): void
    {
        Carbon::setTestNow('2026-05-07 15:00:00');
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        [$user, $posto, $operacaoUuid] = $this->createCiotOperacaoScenario();
        $actingUser = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($actingUser, 'sanctum')->postJson('/api/lancamento/estorno/token', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
        ])->assertOk();

        $response = $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($actingUser, 'sanctum')->postJson('/api/lancamento/estorno/token', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'É necessário um intervalo de 5 minutos para gerar um novo token!');
    }

    public function test_store_invalidates_active_token_when_whatsapp_fails(): void
    {
        Carbon::setTestNow('2026-05-07 15:00:00');
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        [$user, $posto, $operacaoUuid] = $this->createCiotOperacaoScenario();
        $actingUser = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $this->mock(EstornoTokenNotificationService::class, function ($mock): void {
            $mock->shouldReceive('sendCiotEstornoToken')
                ->once()
                ->andThrow(new \RuntimeException('Falha webhook'));
        });

        $response = $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($actingUser, 'sanctum')->postJson('/api/lancamento/estorno/token', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
        ]);

        $response->assertStatus(503);

        $this->assertDatabaseHas('lancamento.estorno_tokens', [
            'operacao_uuid' => $operacaoUuid,
            'produto_codigo' => 'CIOT',
        ]);

        $this->assertNotNull(DB::table('lancamento.estorno_tokens')
            ->where('operacao_uuid', $operacaoUuid)
            ->whereNull('consumed_at')
            ->value('invalidated_at'));
    }

    public function test_confirm_reverts_operation_logs_estorno_and_prefixes_anexos(): void
    {
        Carbon::setTestNow('2026-05-07 15:00:00');
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');
        Storage::fake(config('filesystems.default'));

        $sentToken = null;

        Http::fake(function ($request) use (&$sentToken) {
            if (str_contains($request->url(), 'sendMessageRequestEstorno')) {
                $sentToken = $request['token'];
            }

            return Http::response(['ok' => true], 200);
        });

        [$user, $posto, $operacaoUuid, $itemUuid, $lancamentoUuid, $originalPath, $anexoUuid] = $this->createCiotOperacaoScenario(withAnexo: true, tipoSigla: 'SD');
        $actingUser = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($actingUser, 'sanctum')->postJson('/api/lancamento/estorno/token', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
        ])->assertOk();

        $response = $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($actingUser, 'sanctum')->patchJson('/api/lancamento/estorno/confirmar', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
            'token' => $sentToken,
            'motivo' => 'Solicitado pelo beneficiado',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Estorno realizado com sucesso');

        $this->assertDatabaseMissing('lancamento.operacoes', [
            'uuid' => $operacaoUuid,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'lancamento_status' => 'P',
            'lancamento_beneficiario_status' => 'D',
            'saldo_residual' => '1000.00',
            'peso_chegada' => null,
        ]);

        $this->assertDatabaseHas('lancamento.estorno_logs', [
            'operacao_uuid' => $operacaoUuid,
            'lancamento_uuid' => $lancamentoUuid,
            'produto_codigo' => 'CIOT',
            'motivo' => 'Solicitado pelo beneficiado',
        ]);

        $this->assertDatabaseHas('lancamento.estorno_tokens', [
            'operacao_uuid' => $operacaoUuid,
            'consumed_by_uuid' => $user->uuid,
        ]);

        Storage::disk(config('filesystems.default'))->assertMissing($originalPath);
        Storage::disk(config('filesystems.default'))->assertExists(dirname($originalPath).'/D_'.basename($originalPath));

        $payload = (string) DB::table('lancamento.lancamento_anexos')->where('uuid', $anexoUuid)->value('anexo');
        $this->assertStringContainsString('D_'.basename($originalPath), $payload);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'sendMessageSuccessEstorno'));
    }

    public function test_confirm_keeps_success_response_when_post_commit_side_effects_fail(): void
    {
        Carbon::setTestNow('2026-05-07 15:00:00');
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');
        Storage::fake(config('filesystems.default'));

        $sentToken = null;

        Http::fake(function ($request) use (&$sentToken) {
            if (str_contains($request->url(), 'sendMessageRequestEstorno')) {
                $sentToken = $request['token'];

                return Http::response(['ok' => true], 200);
            }

            return Http::response(['error' => true], 500);
        });

        [$user, $posto, $operacaoUuid] = $this->createCiotOperacaoScenario();
        $actingUser = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($actingUser, 'sanctum')->postJson('/api/lancamento/estorno/token', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
        ])->assertOk();

        $response = $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($actingUser, 'sanctum')->patchJson('/api/lancamento/estorno/confirmar', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
            'token' => $sentToken,
            'motivo' => 'Falha de side effect',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Estorno realizado com sucesso');

        $this->assertDatabaseMissing('lancamento.operacoes', [
            'uuid' => $operacaoUuid,
        ]);
    }

    public function test_confirm_rejects_expired_token(): void
    {
        Carbon::setTestNow('2026-05-07 15:00:00');
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        $sentToken = null;

        Http::fake(function ($request) use (&$sentToken) {
            if (str_contains($request->url(), 'sendMessageRequestEstorno')) {
                $sentToken = $request['token'];
            }

            return Http::response(['ok' => true], 200);
        });

        [$user, $posto, $operacaoUuid] = $this->createCiotOperacaoScenario();
        $actingUser = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($actingUser, 'sanctum')->postJson('/api/lancamento/estorno/token', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
        ])->assertOk();

        Carbon::setTestNow('2026-05-07 15:06:00');

        $response = $this->withoutMiddleware(RequireAuthContext::class)
            ->actingAs($actingUser, 'sanctum')->patchJson('/api/lancamento/estorno/confirmar', [
            'produto' => 'CIOT',
            'operacao_uuid' => $operacaoUuid,
            'token' => $sentToken,
            'motivo' => 'Expirado',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Nenhum token encontrado');
    }

    public function test_estorno_routes_use_sanctum_middleware(): void
    {
        $tokenRoute = app('router')->getRoutes()->match(Request::create('/api/lancamento/estorno/token', 'POST'));
        $confirmRoute = app('router')->getRoutes()->match(Request::create('/api/lancamento/estorno/confirmar', 'PATCH'));

        $this->assertContains('auth:sanctum', $tokenRoute->gatherMiddleware());
        $this->assertContains('auth:sanctum', $confirmRoute->gatherMiddleware());
    }

    /**
     * @return array{0:User,1:array{empresa_uuid:string,pessoa_uuid:string,cpf_cnpj:string,nome:string},2:string,3?:string,4?:string,5?:string,6?:string}
     */
    private function createCiotOperacaoScenario(bool $withAnexo = false, string $tipoSigla = 'AD'): array
    {
        $user = $this->createUser('estorno-ciot@example.com');
        $posto = $this->createEmpresa('POSTO ESTORNO', '12345678000199');
        $transportadora = $this->createTransportadora('TRANSPORTADORA ESTORNO', '10280806000134', '12345678');
        $motorista = $this->createMotorista('MOTORISTA ESTORNO', '08232942185');
        $produtoUuid = $this->createProdutoCiot();
        $tipoDocumentoUuid = (string) Str::uuid();
        $lancamentoUuid = (string) Str::uuid();
        $itemUuid = (string) Str::uuid();
        $operacaoUuid = (string) Str::uuid();

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $tipoDocumentoUuid,
            'nome' => $tipoSigla === 'SD' ? 'SALDO' : 'ADIANTAMENTO',
            'sigla' => $tipoSigla,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_doc' => 'DOC-ESTORNO-001',
            'produto_uuid' => $produtoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $itemUuid,
            'valor' => '1000.00',
            'data' => now(),
            'peso_chegada' => $tipoSigla === 'SD' ? '123.000' : null,
            'lancamento_beneficiario_status' => 'U',
            'lancamento_status' => 'L',
            'saldo_residual' => '0.00',
            'conferido' => false,
            'valor_taxa_posto_transp' => '0',
            'valor_taxa_transportadora' => '10.00',
            'cnpj_cpf_beneficiario' => $motorista['cpf'],
            'token' => (string) Str::uuid(),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'liberado' => false,
            'complemento_uuid' => null,
            'empresa_uuid' => $posto['empresa_uuid'],
            'transportadora_uuid' => $transportadora['uuid'],
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => $lancamentoUuid,
            'data_aprovacao' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.operacoes')->insert([
            'uuid' => $operacaoUuid,
            'valor_utilizado' => '500.00',
            'valor_taxa_beneficiario' => '0',
            'data_utilizacao' => now()->toDateString(),
            'faturado' => false,
            'beneficiario_uuid' => $motorista['uuid'],
            'fatura_uuid' => null,
            'lancamento_item_uuid' => $itemUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento_integracao')->insert([
            'uuid' => (string) Str::uuid(),
            'lancamento_uuid' => $lancamentoUuid,
            'protocolo_integracao' => 'PROTOCOLO-ESTORNO',
            'tipo_operacao_integracao' => 'PADRAO',
            'payload_entrada_json' => json_encode([
                'contratado' => [
                    'celular' => '67999990000',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'payload_resposta_json' => '{}',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento_detalhado_beneficiario')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_beneficiario' => 'M',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento_detalhado_motorista')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'motorista_pessoa_uuid' => $motorista['uuid'],
            'cpf' => $motorista['cpf'],
            'nome' => $motorista['nome'],
            'celular' => '67999990000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        if (! $withAnexo) {
            return [$user, $posto, $operacaoUuid];
        }

        $path = "doc-frete/lancamento-item/{$itemUuid}/arquivo-estorno.pdf";
        Storage::disk(config('filesystems.default'))->put($path, 'conteudo');
        $anexoUuid = (string) Str::uuid();

        DB::table('lancamento.lancamento_anexos')->insert([
            'uuid' => $anexoUuid,
            'parcelamento_serial' => 'DOC-ESTORNO-001',
            'data_anexo' => now()->toDateString(),
            'usuario_anexo' => $user->uuid,
            'anexo' => json_encode([
                'd' => (string) config('filesystems.default'),
                'p' => $path,
                'n' => 'arquivo-estorno.pdf',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $posto, $operacaoUuid, $itemUuid, $lancamentoUuid, $path, $anexoUuid];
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
            'nome' => 'Grupo Posto Estorno',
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
