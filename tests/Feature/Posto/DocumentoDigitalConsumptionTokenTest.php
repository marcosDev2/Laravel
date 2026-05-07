<?php

namespace Tests\Feature\Posto;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentoDigitalConsumptionTokenTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUTO_CIOT_UUID = '88fbf1dd-0507-4780-8432-f6259d37f4c4';

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_gerar_token_envia_whatsapp_e_persiste_token_ativo(): void
    {
        Carbon::setTestNow('2026-05-05 10:30:40');
        config()->set('lancamento.documentos_digitais.consumo_token.return_token_in_response', true);
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        Http::fake([
            'https://whats.example.com/api/sendRegisterTokenMotorista' => Http::response(['ok' => true], 200),
        ]);

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TOKEN');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->postJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/gerar-token');

        $response->assertOk()
            ->assertJsonPath('data.message', 'Token enviado com sucesso.');

        $token = $response->json('data.token');

        $this->assertNotEmpty($token);

        $this->assertDatabaseHas('lancamento.documento_digital_consumo_tokens', [
            'lancamento_uuid' => '98765000-0000-4000-8000-000000000001',
            'posto_pessoa_uuid' => $posto['pessoa_uuid'],
            'produto_codigo' => 'CIOT',
            'telefone' => '67999999999',
            'token_hash' => hash('sha256', $token),
        ]);

        Http::assertSentCount(1);
    }

    public function test_validar_token_retorna_true_para_token_ativo(): void
    {
        Carbon::setTestNow('2026-05-05 10:30:40');
        config()->set('lancamento.documentos_digitais.consumo_token.return_token_in_response', true);
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        Http::fake([
            'https://whats.example.com/api/sendRegisterTokenMotorista' => Http::response(['ok' => true], 200),
        ]);

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TOKEN');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $tokenResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/gerar-token');

        $token = $tokenResponse->json('data.token');

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/posto/documentos-digitais/validar-token', [
            'documento_uuid' => '98765000-0000-4000-8000-000000000001',
            'token' => $token,
        ]);

        $response->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('message', 'Token validado com sucesso.');
    }

    public function test_gerar_token_ciot_lancado_em_outra_empresa_ainda_funciona_para_o_posto(): void
    {
        Carbon::setTestNow('2026-05-05 10:30:40');
        config()->set('lancamento.documentos_digitais.consumo_token.return_token_in_response', true);
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        Http::fake([
            'https://whats.example.com/api/sendRegisterTokenMotorista' => Http::response(['ok' => true], 200),
        ]);

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TOKEN');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $transportadoraEmpresaUuid = (string) Str::uuid();

        Empresa::create([
            'uuid' => $transportadoraEmpresaUuid,
            'pessoa_uuid' => $transportadora['pessoa_uuid'],
            'ativo' => true,
        ]);

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        $this->createCiotLancamentoConsulta(
            empresaUuid: $transportadoraEmpresaUuid,
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $response = $this->actingAs($this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]), 'sanctum')->postJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/gerar-token');

        $response->assertOk()
            ->assertJsonPath('data.message', 'Token enviado com sucesso.');
    }

    public function test_finalizar_consumo_ciot_consome_token_e_cria_operacoes(): void
    {
        Carbon::setTestNow('2026-05-05 10:30:40');
        config()->set('lancamento.documentos_digitais.consumo_token.return_token_in_response', true);
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        Http::fake([
            'https://whats.example.com/api/sendRegisterTokenMotorista' => Http::response(['ok' => true], 200),
        ]);

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TOKEN');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        [$saldoUuid, $adiantamentoUuid] = $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $tokenResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/gerar-token');

        $token = $tokenResponse->json('data.token');

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/posto/documentos-digitais/finalizar', [
            'documento_uuid' => '98765000-0000-4000-8000-000000000001',
            'token' => $token,
            'documentos_uuid' => [$saldoUuid, $adiantamentoUuid],
            'peso_chegada' => 32000,
            'parcelas_consumo' => [
                [
                    'documento_uuid' => $saldoUuid,
                    'tipo_documento' => 'SALDO',
                    'peso_chegada' => 32000,
                ],
                [
                    'documento_uuid' => $adiantamentoUuid,
                    'tipo_documento' => 'ADIANTAMENTO',
                    'valor' => 200,
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Lancamento digital finalizado com sucesso.')
            ->assertJsonPath('data.uuid', '98765000-0000-4000-8000-000000000001');

        $this->assertDatabaseHas('lancamento.operacoes', [
            'lancamento_item_uuid' => $saldoUuid,
            'valor_utilizado' => '1500.00',
        ]);

        $this->assertDatabaseHas('lancamento.operacoes', [
            'lancamento_item_uuid' => $adiantamentoUuid,
            'valor_utilizado' => '200.00',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $saldoUuid,
            'peso_chegada' => '32000',
        ]);

        $this->assertDatabaseHas('lancamento.documento_digital_consumo_tokens', [
            'lancamento_uuid' => '98765000-0000-4000-8000-000000000001',
        ]);

        $this->assertNotNull(DB::table('lancamento.documento_digital_consumo_tokens')
            ->where('lancamento_uuid', '98765000-0000-4000-8000-000000000001')
            ->value('consumed_at'));

        $parcelasResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/parcelas');

        $parcelasResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissing(['lancamento_item_uuid' => $saldoUuid])
            ->assertJsonPath('data.0.lancamento_item_uuid', $adiantamentoUuid);

        $consultaResponse = $this->actingAs($user, 'sanctum')->getJson('/api/posto/consulta-lancamento?produto=CIOT&numero_documento=DOC-98765&cpf_cnpj_motorista=07446758120&placa=BRA2E19');

        $consultaResponse->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_finalizar_consumo_saldo_consume_valor_total_mesmo_com_valor_informado(): void
    {
        Carbon::setTestNow('2026-05-05 10:30:40');
        config()->set('lancamento.documentos_digitais.consumo_token.return_token_in_response', true);
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        Http::fake([
            'https://whats.example.com/api/sendRegisterTokenMotorista' => Http::response(['ok' => true], 200),
        ]);

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TOKEN');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SAL');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        [$saldoUuid, $adiantamentoUuid] = $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $tokenResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/gerar-token');

        $token = $tokenResponse->json('data.token');

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/posto/documentos-digitais/finalizar', [
            'documento_uuid' => '98765000-0000-4000-8000-000000000001',
            'token' => $token,
            'documentos_uuid' => [$saldoUuid],
            'valor' => 1000,
            'peso_chegada' => 32000,
            'parcelas_consumo' => [
                [
                    'documento_uuid' => $saldoUuid,
                    'tipo_documento' => 'SALDO',
                    'peso_chegada' => 32000,
                    'valor' => 1000,
                ],
            ],
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('lancamento.operacoes', [
            'lancamento_item_uuid' => $saldoUuid,
            'valor_utilizado' => '1500.00',
        ]);

        $parcelasResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/parcelas');

        $parcelasResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissing(['lancamento_item_uuid' => $saldoUuid])
            ->assertJsonPath('data.0.lancamento_item_uuid', $adiantamentoUuid);
    }

    public function test_finalizar_consumo_adiantamento_mantem_saldo_restante_apos_consumo_parcial(): void
    {
        Carbon::setTestNow('2026-05-05 10:30:40');
        config()->set('lancamento.documentos_digitais.consumo_token.return_token_in_response', true);
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        Http::fake([
            'https://whats.example.com/api/sendRegisterTokenMotorista' => Http::response(['ok' => true], 200),
        ]);

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TOKEN');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        [$saldoUuid, $adiantamentoUuid] = $this->createCiotLancamentoConsulta(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $tokenResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/gerar-token');

        $token = $tokenResponse->json('data.token');

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/posto/documentos-digitais/finalizar', [
            'documento_uuid' => '98765000-0000-4000-8000-000000000001',
            'token' => $token,
            'documentos_uuid' => [$adiantamentoUuid],
            'valor' => 200,
            'parcelas_consumo' => [
                [
                    'documento_uuid' => $adiantamentoUuid,
                    'tipo_documento' => 'ADIANTAMENTO',
                    'valor' => 200,
                ],
            ],
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('lancamento.operacoes', [
            'lancamento_item_uuid' => $adiantamentoUuid,
            'valor_utilizado' => '200.00',
        ]);

        $parcelasResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/parcelas');

        $parcelasResponse->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.lancamento_item_uuid', $adiantamentoUuid)
            ->assertJsonPath('data.0.valor_pago', 200)
            ->assertJsonPath('data.0.valor_disponivel', 300)
            ->assertJsonPath('data.1.lancamento_item_uuid', $saldoUuid);

        $consultaResponse = $this->actingAs($user, 'sanctum')->getJson('/api/posto/consulta-lancamento?produto=CIOT&numero_documento=DOC-98765&cpf_cnpj_motorista=07446758120&placa=BRA2E19');

        $consultaResponse->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.transportadoras.0.docs.0.lancamento_item_uuid', $adiantamentoUuid)
            ->assertJsonPath('data.0.transportadoras.0.docs.0.valor', 200)
            ->assertJsonPath('data.0.transportadoras.0.docs.0.valor_pag', '200.00');
    }

    public function test_listagem_documentos_digitais_retorna_apenas_parcelas_ainda_disponiveis_apos_consumo(): void
    {
        Carbon::setTestNow('2026-05-05 10:30:40');
        config()->set('lancamento.documentos_digitais.consumo_token.return_token_in_response', true);
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        Http::fake([
            'https://whats.example.com/api/sendRegisterTokenMotorista' => Http::response(['ok' => true], 200),
        ]);

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TOKEN');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $tipoAdiantamento1Uuid = $this->createTipoDocumento('ADIANTAMENTO 1', 'AD1');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        [$saldoUuid, $adiantamentoUuid, $adiantamento1Uuid] = $this->createCiotLancamentoConsultaComTresParcelas(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            tipoAdiantamento1Uuid: $tipoAdiantamento1Uuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $tokenResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/gerar-token');

        $token = $tokenResponse->json('data.token');

        $this->actingAs($user, 'sanctum')->postJson('/api/posto/documentos-digitais/finalizar', [
            'documento_uuid' => '98765000-0000-4000-8000-000000000001',
            'token' => $token,
            'documentos_uuid' => [$saldoUuid, $adiantamentoUuid, $adiantamento1Uuid],
            'peso_chegada' => 32000,
            'parcelas_consumo' => [
                [
                    'documento_uuid' => $saldoUuid,
                    'tipo_documento' => 'SALDO',
                    'peso_chegada' => 32000,
                ],
                [
                    'documento_uuid' => $adiantamentoUuid,
                    'tipo_documento' => 'ADIANTAMENTO',
                    'valor' => 500,
                ],
                [
                    'documento_uuid' => $adiantamento1Uuid,
                    'tipo_documento' => 'ADIANTAMENTO 1',
                    'valor' => 200,
                ],
            ],
        ])->assertOk();

        $query = http_build_query([
            'cpf_cnpj_motorista' => '07446758120',
            'cpf_cnpj_transportadora' => $transportadora['cpf_cnpj'],
            'numero_documento' => 'DOC-98765',
            'placa' => 'BRA2E19',
            'produto' => 'CIOT,FRETE_DIGITAL',
        ]);

        $listResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/posto/documentos-digitais?'.$query);

        $listResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.uuid', '98765000-0000-4000-8000-000000000001')
            ->assertJsonPath('data.0.parcelas_count', 1)
            ->assertJsonPath('data.0.tem_saldo', false)
            ->assertJsonPath('data.0.valor', 363.7)
            ->assertJsonPath('data.0.valor_disponivel', 363.7)
            ->assertJsonPath('data.0.valor_pago', 200)
            ->assertJsonPath('data.0.valor_total', 363.7);
    }

    public function test_documento_digital_some_da_listagem_quando_todo_valor_foi_consumido(): void
    {
        Carbon::setTestNow('2026-05-05 10:30:40');
        config()->set('lancamento.documentos_digitais.consumo_token.return_token_in_response', true);
        config()->set('services.meta_webhook.base_url', 'https://whats.example.com/api');
        config()->set('services.meta_webhook.jwt_key', 'segredo-teste');

        Http::fake([
            'https://whats.example.com/api/sendRegisterTokenMotorista' => Http::response(['ok' => true], 200),
        ]);

        $user = $this->createUser();
        $posto = $this->createPosto('POSTO TOKEN');
        $transportadora = $this->createTransportadora('TRANSPORTADORA TOKEN');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $tipoAdiantamento1Uuid = $this->createTipoDocumento('ADIANTAMENTO 1', 'AD1');

        $this->createProduto(self::PRODUTO_CIOT_UUID, 'CIOT', 'CIOT', $posto['pessoa_uuid']);
        [$saldoUuid, $adiantamentoUuid, $adiantamento1Uuid] = $this->createCiotLancamentoConsultaComTresParcelas(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoSaldoUuid: $tipoSaldoUuid,
            tipoAdiantamentoUuid: $tipoAdiantamentoUuid,
            tipoAdiantamento1Uuid: $tipoAdiantamento1Uuid,
        );

        $this->createAuthContextForPosto($user->uuid, $posto['pessoa_uuid']);

        $user = $this->userWithContext($user, [
            'contexto_tipo_pessoa' => 'posto',
            'contexto_pessoa_uuid' => $posto['pessoa_uuid'],
        ]);

        $tokenResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/gerar-token');

        $token = $tokenResponse->json('data.token');

        $this->actingAs($user, 'sanctum')->postJson('/api/posto/documentos-digitais/finalizar', [
            'documento_uuid' => '98765000-0000-4000-8000-000000000001',
            'token' => $token,
            'documentos_uuid' => [$saldoUuid, $adiantamentoUuid, $adiantamento1Uuid],
            'peso_chegada' => 32000,
            'parcelas_consumo' => [
                [
                    'documento_uuid' => $saldoUuid,
                    'tipo_documento' => 'SALDO',
                    'peso_chegada' => 32000,
                ],
                [
                    'documento_uuid' => $adiantamentoUuid,
                    'tipo_documento' => 'ADIANTAMENTO',
                    'valor' => 500,
                ],
                [
                    'documento_uuid' => $adiantamento1Uuid,
                    'tipo_documento' => 'ADIANTAMENTO 1',
                    'valor' => 563.7,
                ],
            ],
        ])->assertOk();

        $listResponse = $this->actingAs($user, 'sanctum')->getJson('/api/posto/documentos-digitais?produto=CIOT');

        $listResponse->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $parcelasResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/posto/documentos-digitais/98765000-0000-4000-8000-000000000001/parcelas');

        $parcelasResponse->assertOk()
            ->assertJsonCount(0, 'data');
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

    private function createTransportadora(string $nome): array
    {
        $pessoa = Pessoa::factory()->pessoaJuridica()->transportadora()->create([
            'nome' => $nome,
            'ativo' => true,
        ]);

        return [
            'pessoa_uuid' => $pessoa->uuid,
            'cpf_cnpj' => (string) DB::table('crm.pessoa')->where('uuid', $pessoa->uuid)->value('cpf_cnpj'),
        ];
    }

    private function createTipoDocumento(string $nome, string $sigla): string
    {
        $uuid = (string) Str::uuid();

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'sigla' => $sigla,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createProduto(string $uuid, string $codigo, string $nome, string $pessoaUuid): void
    {
        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'codigo' => $codigo,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array{0:string,1:string}
     */
    private function createCiotLancamentoConsulta(
        string $empresaUuid,
        string $transportadoraUuid,
        string $tipoSaldoUuid,
        string $tipoAdiantamentoUuid,
    ): array {
        $now = now();
        $lancamentoUuid = '98765000-0000-4000-8000-000000000001';

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_unico' => 1002,
            'numero_doc' => 'DOC-98765',
            'produto_uuid' => self::PRODUTO_CIOT_UUID,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $saldoUuid = (string) Str::uuid();
        $adiantamentoUuid = (string) Str::uuid();

        foreach ([
            ['uuid' => $saldoUuid, 'tipo_documento_uuid' => $tipoSaldoUuid, 'valor' => '1500.00'],
            ['uuid' => $adiantamentoUuid, 'tipo_documento_uuid' => $tipoAdiantamentoUuid, 'valor' => '500.00'],
        ] as $item) {
            DB::table('lancamento.lancamento_item')->insert([
                'uuid' => $item['uuid'],
                'valor' => $item['valor'],
                'data' => $now,
                'lancamento_beneficiario_status' => 'L',
                'lancamento_status' => 'L',
                'saldo_residual' => '0',
                'conferido' => false,
                'valor_taxa_posto_transp' => '0',
                'valor_taxa_transportadora' => '0',
                'cnpj_cpf_beneficiario' => '07446758120',
                'token' => (string) Str::uuid(),
                'motivo_reprovacao_uuid' => null,
                'tipo_documento_uuid' => $item['tipo_documento_uuid'],
                'complemento_uuid' => null,
                'empresa_uuid' => $empresaUuid,
                'transportadora_uuid' => $transportadoraUuid,
                'faturado_transportadora' => false,
                'fatura_transportadora_uuid' => null,
                'lancamento_uuid' => $lancamentoUuid,
                'data_aprovacao' => null,
                'peso_chegada' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('lancamento.lancamento_integracao')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_operacao_integracao' => 'PADRAO',
            'status_operacional' => 'EMITIDO',
            'payload_entrada_json' => json_encode([
                'obs' => 'Documento com parcelas disponíveis',
                'contratado' => [
                    'celular' => '67988888888',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_motorista')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'motorista_pessoa_uuid' => null,
            'cpf' => '07446758120',
            'nome' => 'Motorista Lyzi',
            'celular' => '67999999999',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_proprietario')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'proprietario_pessoa_uuid' => null,
            'cpf_cnpj' => '11222333000181',
            'nome' => 'Lyzi LTDA',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_beneficiario')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_beneficiario' => 'M',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $veiculoUuid = (string) Str::uuid();

        DB::table('lancamento.veiculo')->insert([
            'uuid' => $veiculoUuid,
            'rntrc' => '12345678',
            'placa' => 'BRA2E19',
            'tipo' => 'CAVALO',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_veiculo')->insert([
            'uuid' => (string) Str::uuid(),
            'lancamento_uuid' => $lancamentoUuid,
            'veiculo_uuid' => $veiculoUuid,
            'veiculo_tipo' => 'CAVALO',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$saldoUuid, $adiantamentoUuid];
    }

    /**
     * @return array{0:string,1:string,2:string}
     */
    private function createCiotLancamentoConsultaComTresParcelas(
        string $empresaUuid,
        string $transportadoraUuid,
        string $tipoSaldoUuid,
        string $tipoAdiantamentoUuid,
        string $tipoAdiantamento1Uuid,
    ): array {
        $now = now();
        $lancamentoUuid = '98765000-0000-4000-8000-000000000001';

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_unico' => 1002,
            'numero_doc' => 'DOC-98765',
            'produto_uuid' => self::PRODUTO_CIOT_UUID,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $saldoUuid = (string) Str::uuid();
        $adiantamentoUuid = (string) Str::uuid();
        $adiantamento1Uuid = (string) Str::uuid();

        foreach ([
            ['uuid' => $saldoUuid, 'tipo_documento_uuid' => $tipoSaldoUuid, 'valor' => '5600.00'],
            ['uuid' => $adiantamentoUuid, 'tipo_documento_uuid' => $tipoAdiantamentoUuid, 'valor' => '500.00'],
            ['uuid' => $adiantamento1Uuid, 'tipo_documento_uuid' => $tipoAdiantamento1Uuid, 'valor' => '563.70'],
        ] as $item) {
            DB::table('lancamento.lancamento_item')->insert([
                'uuid' => $item['uuid'],
                'valor' => $item['valor'],
                'data' => $now,
                'lancamento_beneficiario_status' => 'L',
                'lancamento_status' => 'L',
                'saldo_residual' => '0',
                'conferido' => false,
                'valor_taxa_posto_transp' => '0',
                'valor_taxa_transportadora' => '0',
                'cnpj_cpf_beneficiario' => '07446758120',
                'token' => (string) Str::uuid(),
                'motivo_reprovacao_uuid' => null,
                'tipo_documento_uuid' => $item['tipo_documento_uuid'],
                'complemento_uuid' => null,
                'empresa_uuid' => $empresaUuid,
                'transportadora_uuid' => $transportadoraUuid,
                'faturado_transportadora' => false,
                'fatura_transportadora_uuid' => null,
                'lancamento_uuid' => $lancamentoUuid,
                'data_aprovacao' => null,
                'peso_chegada' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('lancamento.lancamento_integracao')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_operacao_integracao' => 'PADRAO',
            'status_operacional' => 'EMITIDO',
            'payload_entrada_json' => json_encode([
                'obs' => 'Documento com parcelas disponíveis',
                'contratado' => [
                    'celular' => '67988888888',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_motorista')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'motorista_pessoa_uuid' => null,
            'cpf' => '07446758120',
            'nome' => 'Motorista Lyzi',
            'celular' => '67999999999',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_proprietario')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'proprietario_pessoa_uuid' => null,
            'cpf_cnpj' => '11222333000181',
            'nome' => 'Lyzi LTDA',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_beneficiario')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_beneficiario' => 'M',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $veiculoUuid = (string) Str::uuid();

        DB::table('lancamento.veiculo')->insert([
            'uuid' => $veiculoUuid,
            'rntrc' => '12345678',
            'placa' => 'BRA2E19',
            'tipo' => 'CAVALO',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lancamento.lancamento_detalhado_veiculo')->insert([
            'uuid' => (string) Str::uuid(),
            'lancamento_uuid' => $lancamentoUuid,
            'veiculo_uuid' => $veiculoUuid,
            'veiculo_tipo' => 'CAVALO',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$saldoUuid, $adiantamentoUuid, $adiantamento1Uuid];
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
