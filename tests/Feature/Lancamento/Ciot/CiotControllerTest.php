<?php

namespace Tests\Feature\Lancamento\Ciot;

use App\Models\Logs\IntegracaoAuditoria;
use App\Models\Logs\SystemLog;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Lancamento\Ciot\Concerns\CreatesCiotDomainData;
use Tests\TestCase;

class CiotControllerTest extends TestCase
{
    use CreatesCiotDomainData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.antt.base_url', 'https://antt.test');
        Config::set('services.antt.timeout', 30);
        Config::set('services.antt.connect_timeout', 10);
        Config::set('services.antt.cert_path', '/tmp/antt-cert.pem');
        Config::set('services.antt.key_path', '/tmp/antt-key.pem');
        Config::set('services.antt.verify_ssl', true);
        Config::set('services.antt.ciot_ipef_codigo', '12345678');
        Config::set('services.antt.ciot_sequencial_digitos', 9);
        Config::set('app.timezone', 'America/Cuiaba');
        Config::set('database.audit_connection', (string) config('database.default'));

        $this->ensureSystemLogsTable();
        $this->ensureIntegracaoAuditoriasTable();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_store_emits_ciot_via_integration_token_and_persists_aggregate(): void
    {
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $motorista = $this->createMotorista('VINICIUS WILLIAN RAMIRES', '08232942185');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $tiposDocumento = $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
            'motorista' => [
                'cpf' => $motorista['cpf'],
                'nome' => $motorista['nome'],
                'celular' => '67999729033',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.lancamento_item_uuids.0', fn ($value) => is_string($value) && $value !== '')
            ->assertJsonPath('data.protocolo_antt', 'PROTOCOLO-123')
            ->assertJsonPath('data.ciot_numero', fn ($value) => is_string($value) && str_ends_with($value, '4321'))
            ->assertJsonPath('data.tipo_operacao', 'PADRAO');

        $lancamentoUuid = $response->json('data.lancamento_uuid');
        $itemUuids = $response->json('data.lancamento_item_uuids');
        $inteiroBase = $response->json('data.inteiro_base');
        $numeroUnico = DB::table('lancamento.lancamento')
            ->where('uuid', $lancamentoUuid)
            ->value('numero_unico');

        $this->assertDatabaseHas('lancamento.lancamento', [
            'uuid' => $lancamentoUuid,
            'numero_doc' => '12345',
        ]);
        $this->assertIsNumeric($numeroUnico);
        $this->assertSame(
            str_pad((string) $numeroUnico, 9, '0', STR_PAD_LEFT),
            substr((string) $inteiroBase, -9)
        );

        $this->assertCount(3, $itemUuids);
        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuids[0],
            'lancamento_uuid' => $lancamentoUuid,
            'transportadora_uuid' => $contractante['uuid'],
            'empresa_uuid' => $contractante['empresa_uuid'],
            'tipo_documento_uuid' => $tiposDocumento['SD'],
            'liberado' => false,
            'peso_chegada' => null,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_informacoes_saldo', [
            'lancamento_uuid' => $lancamentoUuid,
            'peso_inicio' => '90000.000',
            'calculado_integracao' => true,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_integracao', [
            'lancamento_uuid' => $lancamentoUuid,
            'integracao_token_uuid' => $token['uuid'],
            'tipo_operacao_integracao' => 'PADRAO',
            'protocolo_integracao' => 'PROTOCOLO-123',
            'status_operacional' => 'EMITIDO',
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_detalhado_contratante', [
            'lancamento_uuid' => $lancamentoUuid,
            'pessoa_uuid_transportadora' => $contractante['uuid'],
        ]);

        $log = $this->latestRequestEntryLog();
        $this->assertSame('api/lancamento/ciot', $log->route);
        $this->assertSame('POST', $log->new_values['http_method'] ?? null);
        $this->assertSame('CIOT', $log->new_values['produto_codigo_esperado'] ?? null);
        $this->assertSame('lancamento.ciot.store', $log->new_values['ability_esperada'] ?? null);
        $this->assertSame('bearer_token', $log->new_values['auth_mode_detectado'] ?? null);
        $this->assertSame($contractante['cpf_cnpj'], $log->new_values['body']['cpf_cnpj_emitente'] ?? null);

        $audit = $this->latestIntegrationAudit();
        $this->assertSame('CIOT', $audit->produto_codigo);
        $this->assertSame('lancamento.ciot.store', $audit->ability);
        $this->assertSame('POST', $audit->http_method);
        $this->assertSame('api/lancamento/ciot', $audit->route);
        $this->assertSame('bearer_token', $audit->auth_mode);
        $this->assertSame($token['plain_text_token'], $audit->bearer_token);
        $this->assertSame($token['uuid'], $audit->integracao_token_uuid);
        $this->assertSame($lancamentoUuid, $audit->lancamento_uuid);
        $this->assertSame('success', $audit->final_status);
        $this->assertSame(201, $audit->http_status);
        $this->assertSame('Request completed successfully.', $audit->message);
        $this->assertNotNull($audit->started_at);
        $this->assertNotNull($audit->finished_at);
        $this->assertCount(3, $audit->integration_request_json ?? []);
        $this->assertCount(3, $audit->integration_response_json ?? []);
        $this->assertSame(
            'DeclaracaoOperacaoTransporte',
            $audit->integration_request_json[2]['operation'] ?? null
        );
        $this->assertSame(
            'DeclaracaoOperacaoTransporte',
            $audit->integration_response_json[2]['operation'] ?? null
        );
        $this->assertSame(
            'PROTOCOLO-123',
            $audit->integration_response_json[2]['payload']['Protocolo'] ?? null
        );
        $this->assertSame(
            $lancamentoUuid,
            $audit->api_response_json['data']['lancamento_uuid'] ?? null
        );

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_motorista', [
            'lancamento_uuid' => $lancamentoUuid,
            'motorista_pessoa_uuid' => null,
            'cpf' => $motorista['cpf'],
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_proprietario', [
            'lancamento_uuid' => $lancamentoUuid,
            'proprietario_pessoa_uuid' => null,
            'cpf_cnpj' => '33759036000102',
            'nome' => 'FROTISTA TESTE',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_documentos', [
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_referencia' => 'DOCUMENTO',
            'numero' => '12345',
            'serie' => '1',
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_detalhado_documentos', [
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_referencia' => 'CIOT',
            'tipo' => 'CIOT',
            'numero' => $inteiroBase.'4321',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_veiculo', [
            'lancamento_uuid' => $lancamentoUuid,
            'veiculo_tipo' => 'CAVALO',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_veiculo', [
            'lancamento_uuid' => $lancamentoUuid,
            'veiculo_tipo' => 'CARRETA_1',
        ]);
    }

    public function test_store_uses_generic_liberado_rule_for_ciot_items(): void
    {
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA LIBERADA', '10280806000134', '12345678');
        $motorista = $this->createMotorista('MOTORISTA LIBERADO', '08232942185');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $tiposDocumento = $this->createTiposDocumento();
        DB::table('faturamento.tipo_documento_liberado')->insert([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'tipo_documento_uuid' => $tiposDocumento['AD'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
                'contratado' => [
                    'cpf_cnpj' => '33759036000102',
                    'nome' => 'FROTISTA TESTE',
                    'rntrc' => '055851544',
                    'categoria' => 'ETC',
                    'celular' => '6798400153',
                ],
                'motorista' => [
                    'cpf' => $motorista['cpf'],
                    'nome' => $motorista['nome'],
                    'celular' => '67999729033',
                ],
            ]));

        $response->assertCreated();

        $itemUuids = $response->json('data.lancamento_item_uuids');

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuids[0],
            'tipo_documento_uuid' => $tiposDocumento['SD'],
            'liberado' => false,
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuids[1],
            'tipo_documento_uuid' => $tiposDocumento['AD'],
            'liberado' => true,
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuids[2],
            'tipo_documento_uuid' => $tiposDocumento['AD1'],
            'liberado' => false,
        ]);
    }

    public function test_store_emits_ciot_via_simple_integration_token(): void
    {
        $this->fakeAnttSuccessFlow();
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $tms = $this->createTms();
        $this->createTiposDocumento();
        $token = $this->issueCentralIntegracaoToken($contractante['uuid'], $tms['uuid'], [$produtoUuid]);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.protocolo_antt', 'PROTOCOLO-123')
            ->assertJsonPath('data.tipo_operacao', 'PADRAO');

        $lancamentoUuid = $response->json('data.lancamento_uuid');

        $this->assertDatabaseHas('lancamento.lancamento_integracao', [
            'lancamento_uuid' => $lancamentoUuid,
            'integracao_token_uuid' => $token['uuid'],
            'tipo_operacao_integracao' => 'PADRAO',
            'protocolo_integracao' => 'PROTOCOLO-123',
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_detalhado_contratante', [
            'lancamento_uuid' => $lancamentoUuid,
            'pessoa_uuid_transportadora' => $contractante['uuid'],
        ]);
    }

    public function test_store_allows_emitente_different_from_token_transportadora(): void
    {
        $this->fakeAnttSuccessFlow();
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $outraTransportadora = $this->createTransportadora('TRANSPORTADORA OUTRA', '55555555000155', '87654321');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $outraTransportadora['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.protocolo_antt', 'PROTOCOLO-123')
            ->assertJsonPath('data.tipo_operacao', 'PADRAO');

        $lancamentoUuid = $response->json('data.lancamento_uuid');

        $this->assertDatabaseHas('lancamento.lancamento_integracao', [
            'lancamento_uuid' => $lancamentoUuid,
            'integracao_token_uuid' => $token['uuid'],
            'tipo_operacao_integracao' => 'PADRAO',
            'protocolo_integracao' => 'PROTOCOLO-123',
        ]);
        $this->assertDatabaseHas('lancamento.lancamento_detalhado_contratante', [
            'lancamento_uuid' => $lancamentoUuid,
            'pessoa_uuid_transportadora' => $contractante['uuid'],
        ]);
    }

    public function test_show_returns_local_ciot_data_for_same_integration_token(): void
    {
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $motorista = $this->createMotorista('VINICIUS WILLIAN RAMIRES', '08232942185');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
            'motorista' => [
                'cpf' => $motorista['cpf'],
                'nome' => $motorista['nome'],
                'celular' => '67999729033',
            ],
        ]);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $storeResponse->assertCreated();

        $ciotNumero = $storeResponse->json('data.ciot_numero');
        $lancamentoUuid = $storeResponse->json('data.lancamento_uuid');

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->getJson('/api/lancamento/ciot/'.$ciotNumero);

        $response->assertOk()
            ->assertJsonPath('data.ciot_numero', $ciotNumero)
            ->assertJsonPath('data.lancamento_uuid', $lancamentoUuid)
            ->assertJsonPath('data.status', 'EMITIDO')
            ->assertJsonPath('data.protocolo_antt', 'PROTOCOLO-123')
            ->assertJsonPath('data.tipo_operacao', 'PADRAO')
            ->assertJsonPath('data.documento.tipo', 'CTE')
            ->assertJsonPath('data.documento.numero', '12345')
            ->assertJsonPath('data.documento.serie', '1')
            ->assertJsonPath('data.contratado.cpf_cnpj', '33759036000102')
            ->assertJsonPath('data.contratado.nome', 'FROTISTA TESTE')
            ->assertJsonPath('data.motorista.cpf', $motorista['cpf'])
            ->assertJsonPath('data.veiculos.0.tipo', 'CAVALO')
            ->assertJsonPath('data.veiculos.0.placa', 'LXJ4J09')
            ->assertJsonPath('data.datas.inicio', '2026-04-05')
            ->assertJsonPath('data.datas.fim_previsto', '2026-04-05')
            ->assertJsonPath('data.pagamento.tipo_beneficiario', 'M');

        $audit = $this->latestIntegrationAudit();
        $this->assertSame('GET', $audit->http_method);
        $this->assertSame('api/lancamento/ciot/'.$ciotNumero, $audit->route);
        $this->assertSame($token['uuid'], $audit->integracao_token_uuid);
        $this->assertSame($lancamentoUuid, $audit->lancamento_uuid);
        $this->assertSame('success', $audit->final_status);
        $this->assertSame(200, $audit->http_status);
    }

    public function test_show_rejects_ciot_from_other_transportadora_scope(): void
    {
        $this->fakeAnttSuccessFlow();

        $primeiraTransportadora = $this->createTransportadora('TRANSPORTADORA 1', '10280806000199', '12345678');
        $segundaTransportadora = $this->createTransportadora('TRANSPORTADORA 2', '55555555000155', '87654321');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $primeiroToken = $this->issueCiotIntegrationToken($primeiraTransportadora['uuid'], $produtoUuid);
        $segundoToken = $this->issueCiotIntegrationToken($segundaTransportadora['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $primeiraTransportadora['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$primeiroToken['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $storeResponse->assertCreated();
        $ciotNumero = $storeResponse->json('data.ciot_numero');

        $response = $this->withHeader('Authorization', 'Bearer '.$segundoToken['plain_text_token'])
            ->getJson('/api/lancamento/ciot/'.$ciotNumero);

        $response->assertStatus(404)
            ->assertJsonPath('message', 'CIOT nao encontrado.');

        $audit = $this->latestIntegrationAudit();
        $this->assertSame('GET', $audit->http_method);
        $this->assertSame($segundoToken['uuid'], $audit->integracao_token_uuid);
        $this->assertSame('error', $audit->final_status);
        $this->assertSame(404, $audit->http_status);
        $this->assertSame('CIOT nao encontrado.', $audit->message);
    }

    public function test_cancel_cancels_ciot_and_show_returns_cancelamento_metadata(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 02:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithCancel();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
        ]);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $storeResponse->assertCreated();

        $ciotNumero = $storeResponse->json('data.ciot_numero');
        $lancamentoUuid = $storeResponse->json('data.lancamento_uuid');

        $cancelResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$ciotNumero.'/cancelar', [
                'motivo' => 'Erro operacional',
            ]);

        $cancelResponse->assertOk()
            ->assertJsonPath('data.ciot_numero', $ciotNumero)
            ->assertJsonPath('data.status', 'CANCELADO')
            ->assertJsonPath('data.protocolo_antt', 'PROTOCOLO-CANCEL-123')
            ->assertJsonPath('data.cancelado_em', fn ($value) => is_string($value) && $value !== '');

        $this->assertDatabaseHas('lancamento.lancamento_integracao', [
            'lancamento_uuid' => $lancamentoUuid,
            'status_operacional' => 'CANCELADO',
            'motivo_cancelamento' => 'Erro operacional',
            'protocolo_antt_cancelamento' => 'PROTOCOLO-CANCEL-123',
        ]);
        $this->assertSame(
            3,
            DB::table('lancamento.lancamento_item')
                ->where('lancamento_uuid', $lancamentoUuid)
                ->where('lancamento_status', 'C')
                ->count()
        );

        $audit = $this->latestIntegrationAudit();
        $this->assertSame('POST', $audit->http_method);
        $this->assertSame('api/lancamento/ciot/'.$ciotNumero.'/cancelar', $audit->route);
        $this->assertSame($token['uuid'], $audit->integracao_token_uuid);
        $this->assertSame($lancamentoUuid, $audit->lancamento_uuid);
        $this->assertSame('success', $audit->final_status);
        $this->assertSame(200, $audit->http_status);
        $this->assertCount(1, $audit->integration_request_json ?? []);
        $this->assertCount(1, $audit->integration_response_json ?? []);
        $this->assertSame(
            'CancelamentoOperacaoTransporte',
            $audit->integration_request_json[0]['operation'] ?? null
        );
        $this->assertSame(
            'CancelamentoOperacaoTransporte',
            $audit->integration_response_json[0]['operation'] ?? null
        );

        $showResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->getJson('/api/lancamento/ciot/'.$ciotNumero);

        $showResponse->assertOk()
            ->assertJsonPath('data.status', 'CANCELADO')
            ->assertJsonPath('data.cancelamento.motivo', 'Erro operacional')
            ->assertJsonPath('data.cancelamento.protocolo_antt', 'PROTOCOLO-CANCEL-123')
            ->assertJsonPath('data.cancelamento.data', fn ($value) => is_string($value) && $value !== '')
            ->assertJsonPath('data.datas.cancelamento', fn ($value) => is_string($value) && $value !== '');
    }

    public function test_cancel_rejects_ciot_from_other_transportadora_scope(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 02:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithCancel();

        $primeiraTransportadora = $this->createTransportadora('TRANSPORTADORA 1', '10280806000199', '12345678');
        $segundaTransportadora = $this->createTransportadora('TRANSPORTADORA 2', '55555555000155', '87654321');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $primeiroToken = $this->issueCiotIntegrationToken($primeiraTransportadora['uuid'], $produtoUuid);
        $segundoToken = $this->issueCiotIntegrationToken($segundaTransportadora['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$primeiroToken['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $primeiraTransportadora['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$segundoToken['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/cancelar', [
                'motivo' => 'Erro operacional',
            ]);

        $response->assertStatus(404)
            ->assertJsonPath('message', 'CIOT nao encontrado.');
    }

    public function test_cancel_rejects_missing_motivo(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 02:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithCancel();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/cancelar', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['motivo']);
    }

    public function test_cancel_rejects_generic_motivo(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 02:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithCancel();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/cancelar', [
                'motivo' => 'n/a',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['motivo']);
    }

    public function test_cancel_rejects_already_canceled_ciot(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 02:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithCancel();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();
        $ciotNumero = $storeResponse->json('data.ciot_numero');

        $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$ciotNumero.'/cancelar', [
                'motivo' => 'Erro operacional',
            ])
            ->assertOk();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$ciotNumero.'/cancelar', [
                'motivo' => 'Erro operacional',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'CIOT ja cancelado.');
    }

    public function test_cancel_rejects_tipo_um_when_deadline_expires(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-06 02:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithCancel();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'data_inicio' => '2026-04-05',
                'data_fim' => '2026-04-05',
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/cancelar', [
                'motivo' => 'Erro operacional',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Prazo de cancelamento do CIOT expirado.');
    }

    public function test_cancel_rejects_tipo_tres_when_deadline_expires(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 02:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithCancel();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'data_fim' => '2026-04-05',
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $storeResponse->assertCreated();

        DB::table('lancamento.lancamento_integracao')
            ->where('lancamento_uuid', $storeResponse->json('data.lancamento_uuid'))
            ->update([
                'created_at' => Carbon::parse('2026-03-30 01:59:59', 'America/Cuiaba'),
                'updated_at' => Carbon::parse('2026-03-30 01:59:59', 'America/Cuiaba'),
            ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/cancelar', [
                'motivo' => 'Erro operacional',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Prazo de cancelamento do CIOT expirado.');
    }

    public function test_cancel_rejects_tipo_um_when_dates_are_missing_for_deadline_validation(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 02:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithCancel();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();

        DB::table('lancamento.lancamento_detalhado_periodo_viagem')
            ->where('lancamento_uuid', $storeResponse->json('data.lancamento_uuid'))
            ->update([
                'inicio' => null,
                'updated_at' => now(),
            ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/cancelar', [
                'motivo' => 'Erro operacional',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Nao foi possivel validar o prazo de cancelamento do CIOT.');
    }

    public function test_cancel_does_not_change_local_state_when_antt_returns_business_error(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 02:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();
        $lancamentoUuid = $storeResponse->json('data.lancamento_uuid');

        $this->fakeAnttCancelError();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/cancelar', [
                'motivo' => 'Erro operacional',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Erro no cancelamento ANTT.');

        $this->assertDatabaseHas('lancamento.lancamento_integracao', [
            'lancamento_uuid' => $lancamentoUuid,
            'status_operacional' => 'EMITIDO',
            'motivo_cancelamento' => null,
            'protocolo_antt_cancelamento' => null,
            'cancelado_em' => null,
        ]);
        $this->assertSame(
            3,
            DB::table('lancamento.lancamento_item')
                ->where('lancamento_uuid', $lancamentoUuid)
                ->where('lancamento_status', 'L')
                ->count()
        );
    }

    public function test_close_closes_tipo_um_ciot_and_show_returns_encerramento_metadata(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();
        $ciotNumero = $storeResponse->json('data.ciot_numero');
        $lancamentoUuid = $storeResponse->json('data.lancamento_uuid');

        $closeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$ciotNumero.'/encerrar', [
                'peso_carga_total' => 87500.55,
            ]);

        $closeResponse->assertOk()
            ->assertJsonPath('data.ciot_numero', $ciotNumero)
            ->assertJsonPath('data.status', 'ENCERRADO')
            ->assertJsonPath('data.protocolo_antt', 'PROTOCOLO-CLOSE-123')
            ->assertJsonPath('data.encerrado_em', fn ($value) => is_string($value) && $value !== '');

        $this->assertDatabaseHas('lancamento.lancamento_integracao', [
            'lancamento_uuid' => $lancamentoUuid,
            'status_operacional' => 'ENCERRADO',
            'protocolo_antt_encerramento' => 'PROTOCOLO-CLOSE-123',
        ]);

        $dadosEncerramento = json_decode((string) DB::table('lancamento.lancamento_integracao')
            ->where('lancamento_uuid', $lancamentoUuid)
            ->value('dados_encerramento'), true);

        $this->assertSame([
            'peso_carga_total' => 87500.55,
        ], $dadosEncerramento);

        $audit = $this->latestIntegrationAudit();
        $this->assertSame('POST', $audit->http_method);
        $this->assertSame('api/lancamento/ciot/'.$ciotNumero.'/encerrar', $audit->route);
        $this->assertSame($token['uuid'], $audit->integracao_token_uuid);
        $this->assertSame($lancamentoUuid, $audit->lancamento_uuid);
        $this->assertSame('success', $audit->final_status);
        $this->assertSame(200, $audit->http_status);
        $this->assertCount(1, $audit->integration_request_json ?? []);
        $this->assertCount(1, $audit->integration_response_json ?? []);
        $this->assertSame(
            'EncerramentoOperacaoTransporte',
            $audit->integration_request_json[0]['operation'] ?? null
        );
        $this->assertSame(
            'EncerramentoOperacaoTransporte',
            $audit->integration_response_json[0]['operation'] ?? null
        );

        $showResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->getJson('/api/lancamento/ciot/'.$ciotNumero);

        $showResponse->assertOk()
            ->assertJsonPath('data.status', 'ENCERRADO')
            ->assertJsonPath('data.encerramento.protocolo_antt', 'PROTOCOLO-CLOSE-123')
            ->assertJsonPath('data.encerramento.data', fn ($value) => is_string($value) && $value !== '')
            ->assertJsonPath('data.encerramento.dados.peso_carga_total', 87500.55)
            ->assertJsonPath('data.datas.encerramento', fn ($value) => is_string($value) && $value !== '');
    }

    public function test_close_closes_tipo_tres_ciot(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'data_fim' => '2026-04-05',
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $storeResponse->assertCreated();
        $ciotNumero = $storeResponse->json('data.ciot_numero');

        $closeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$ciotNumero.'/encerrar', [
                'rotas' => [
                    [
                        'codigo_municipio_origem' => '5000609',
                        'codigo_municipio_destino' => '5008305',
                        'codigo_natureza_carga' => '0001',
                        'peso_carga' => 500,
                        'quantidade_viagens' => 1,
                    ],
                ],
            ]);

        $closeResponse->assertOk()
            ->assertJsonPath('data.status', 'ENCERRADO')
            ->assertJsonPath('data.protocolo_antt', 'PROTOCOLO-CLOSE-123');

        $showResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->getJson('/api/lancamento/ciot/'.$ciotNumero);

        $showResponse->assertOk()
            ->assertJsonPath('data.status', 'ENCERRADO')
            ->assertJsonPath('data.encerramento.dados.rotas.0.codigo_municipio_origem', '5000609')
            ->assertJsonPath('data.encerramento.dados.rotas.0.codigo_municipio_destino', '5008305')
            ->assertJsonPath('data.encerramento.dados.rotas.0.codigo_natureza_carga', '0001')
            ->assertJsonPath('data.encerramento.dados.rotas.0.quantidade_viagens', 1);
    }

    public function test_close_rejects_ciot_from_other_transportadora_scope(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $primeiraTransportadora = $this->createTransportadora('TRANSPORTADORA 1', '10280806000199', '12345678');
        $segundaTransportadora = $this->createTransportadora('TRANSPORTADORA 2', '55555555000155', '87654321');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $primeiroToken = $this->issueCiotIntegrationToken($primeiraTransportadora['uuid'], $produtoUuid);
        $segundoToken = $this->issueCiotIntegrationToken($segundaTransportadora['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$primeiroToken['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $primeiraTransportadora['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$segundoToken['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/encerrar', [
                'peso_carga_total' => 87500.55,
            ]);

        $response->assertStatus(404)
            ->assertJsonPath('message', 'CIOT nao encontrado.');
    }

    public function test_close_rejects_already_closed_ciot(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();
        $ciotNumero = $storeResponse->json('data.ciot_numero');

        $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$ciotNumero.'/encerrar', [
                'peso_carga_total' => 87500.55,
            ])
            ->assertOk();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$ciotNumero.'/encerrar', [
                'peso_carga_total' => 87500.55,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Nao e possivel encerrar CIOT ja encerrado.');
    }

    public function test_close_rejects_canceled_ciot(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithCancel();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();
        $ciotNumero = $storeResponse->json('data.ciot_numero');

        $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$ciotNumero.'/cancelar', [
                'motivo' => 'Erro operacional',
            ])
            ->assertOk();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$ciotNumero.'/encerrar', [
                'peso_carga_total' => 87500.55,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Nao e possivel encerrar CIOT cancelado.');
    }

    public function test_close_rejects_status_different_from_emitido(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();

        DB::table('lancamento.lancamento_integracao')
            ->where('lancamento_uuid', $storeResponse->json('data.lancamento_uuid'))
            ->update([
                'status_operacional' => 'PENDENTE',
                'updated_at' => now(),
            ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/encerrar', [
                'peso_carga_total' => 87500.55,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Status atual nao permite encerramento.');
    }

    public function test_close_rejects_tipo_um_without_peso_carga_total(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/encerrar', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['peso_carga_total']);
    }

    public function test_close_rejects_tipo_um_with_rotas(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/encerrar', [
                'peso_carga_total' => 87500.55,
                'rotas' => [
                    [
                        'codigo_municipio_origem' => '5000609',
                        'codigo_municipio_destino' => '5008305',
                        'codigo_natureza_carga' => '0001',
                        'peso_carga' => 500,
                        'quantidade_viagens' => 1,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['rotas']);
    }

    public function test_close_rejects_tipo_tres_without_rotas(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'data_fim' => '2026-04-05',
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/encerrar', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['rotas']);
    }

    public function test_close_rejects_tipo_tres_with_peso_carga_total(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'data_fim' => '2026-04-05',
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/encerrar', [
                'peso_carga_total' => 87500.55,
                'rotas' => [
                    [
                        'codigo_municipio_origem' => '5000609',
                        'codigo_municipio_destino' => '5008305',
                        'codigo_natureza_carga' => '0001',
                        'peso_carga' => 500,
                        'quantidade_viagens' => 1,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['peso_carga_total']);
    }

    public function test_close_rejects_tipo_tres_with_unknown_city(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlowWithClose();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'data_fim' => '2026-04-05',
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $storeResponse->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/encerrar', [
                'rotas' => [
                    [
                        'codigo_municipio_origem' => '5000609',
                        'codigo_municipio_destino' => '9999999',
                        'codigo_natureza_carga' => '0001',
                        'peso_carga' => 500,
                        'quantidade_viagens' => 1,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['rotas.0.codigo_municipio_destino']);
    }

    public function test_close_does_not_change_local_state_when_antt_returns_business_error(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-05 03:00:00', 'America/Cuiaba'));
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $storeResponse = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
                'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            ]));

        $storeResponse->assertCreated();
        $lancamentoUuid = $storeResponse->json('data.lancamento_uuid');

        $this->fakeAnttCloseError();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot/'.$storeResponse->json('data.ciot_numero').'/encerrar', [
                'peso_carga_total' => 87500.55,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Erro no encerramento ANTT.');

        $this->assertDatabaseHas('lancamento.lancamento_integracao', [
            'lancamento_uuid' => $lancamentoUuid,
            'status_operacional' => 'EMITIDO',
            'protocolo_antt_encerramento' => null,
            'encerrado_em' => null,
        ]);
    }

    public function test_store_rejects_sanctum_user_for_external_only_flow(): void
    {
        $user = $this->createUser('externo-only@example.com');
        $payload = $this->basePayload();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Emissao interna de CIOT nao esta disponivel neste fluxo.');
    }

    public function test_store_rejects_when_antt_transportador_validation_fails(): void
    {
        $this->fakeAnttTransportadorError();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Transportador invalido na ANTT.');

        $this->assertDatabaseCount('lancamento.lancamento', 0);
        $this->assertDatabaseCount('lancamento.lancamento_item', 0);
        $this->assertDatabaseCount('lancamento.lancamento_integracao', 0);
    }

    public function test_store_rejects_when_antt_frota_validation_fails(): void
    {
        $this->fakeAnttFrotaError();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Frota invalida na ANTT.');

        $this->assertDatabaseCount('lancamento.lancamento', 0);
        $this->assertDatabaseCount('lancamento.lancamento_item', 0);
        $this->assertDatabaseCount('lancamento.lancamento_integracao', 0);
    }

    public function test_store_rejects_when_antt_declaracao_returns_business_error(): void
    {
        $this->fakeAnttDeclaracaoError();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Erro de negocio ANTT.');

        $this->assertDatabaseCount('lancamento.lancamento', 0);
        $this->assertDatabaseCount('lancamento.lancamento_item', 0);
        $this->assertDatabaseCount('lancamento.lancamento_integracao', 0);

        $audit = $this->latestIntegrationAudit();
        $this->assertSame($token['plain_text_token'], $audit->bearer_token);
        $this->assertSame($token['uuid'], $audit->integracao_token_uuid);
        $this->assertSame('error', $audit->final_status);
        $this->assertSame(422, $audit->http_status);
        $this->assertSame('Erro de negocio ANTT.', $audit->message);
        $this->assertSame('App\\Exceptions\\ExternalIntegrationException', $audit->exception_class);
        $this->assertCount(3, $audit->integration_request_json ?? []);
        $this->assertCount(3, $audit->integration_response_json ?? []);
        $this->assertSame(
            '301',
            $audit->integration_response_json[2]['payload']['CodigoResposta'] ?? null
        );
        $this->assertSame(
            'Erro de negocio ANTT.',
            $audit->integration_response_json[2]['payload']['Mensagem'] ?? null
        );
    }

    public function test_store_rejects_revoked_integration_token(): void
    {
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer token-inexistente')
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Token invalido.');

        $log = $this->latestRequestEntryLog();
        $this->assertSame('bearer_token', $log->new_values['auth_mode_detectado'] ?? null);
        $this->assertTrue($log->new_values['has_bearer_token'] ?? false);
        $this->assertStringNotContainsString('token-inexistente', json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $audit = $this->latestIntegrationAudit();
        $this->assertSame('error', $audit->final_status);
        $this->assertSame(401, $audit->http_status);
        $this->assertSame('Token invalido.', $audit->message);
        $this->assertSame('token-inexistente', $audit->bearer_token);
        $this->assertNull($audit->integracao_token_uuid);
    }

    public function test_store_rejects_inactive_integration_token(): void
    {
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $tms = $this->createTms();
        $this->createTiposDocumento();
        $token = $this->issueCentralIntegracaoToken($contractante['uuid'], $tms['uuid'], [$produtoUuid], false);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Acesso de integracao inativo.');

        $log = $this->latestRequestEntryLog();
        $this->assertSame('bearer_token', $log->new_values['auth_mode_detectado'] ?? null);
        $this->assertTrue($log->new_values['has_bearer_token'] ?? false);

        $audit = $this->latestIntegrationAudit();
        $this->assertSame('error', $audit->final_status);
        $this->assertSame(403, $audit->http_status);
        $this->assertSame('Acesso de integracao inativo.', $audit->message);
        $this->assertSame($token['plain_text_token'], $audit->bearer_token);
        $this->assertSame($token['uuid'], $audit->integracao_token_uuid);
    }

    public function test_store_rejects_invalidated_integration_token(): void
    {
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $tms = $this->createTms();
        $this->createTiposDocumento();
        $token = $this->issueCentralIntegracaoToken(
            $contractante['uuid'],
            $tms['uuid'],
            [$produtoUuid],
            invalidated: true,
        );

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Acesso de integracao inativo.');
    }

    public function test_store_rejects_integration_token_without_route_product(): void
    {
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $this->createProdutoCiot();
        $produtoOutroUuid = $this->createProduto('OUTRO', 'OUTRO');
        $tms = $this->createTms();
        $this->createTiposDocumento();
        $token = $this->issueCentralIntegracaoToken($contractante['uuid'], $tms['uuid'], [$produtoOutroUuid]);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Token sem acesso ao produto solicitado.');

        $log = $this->latestRequestEntryLog();
        $this->assertSame('bearer_token', $log->new_values['auth_mode_detectado'] ?? null);
        $this->assertTrue($log->new_values['has_bearer_token'] ?? false);
    }

    public function test_store_rejects_integration_token_from_other_product(): void
    {
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProduto('OUTRO', 'OUTRO');
        $this->createProdutoCiot();
        $tms = $this->createTms();
        $this->createTiposDocumento();
        $token = $this->issueCentralIntegracaoToken($contractante['uuid'], $tms['uuid'], [$produtoUuid]);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Token sem acesso ao produto solicitado.');
    }

    public function test_store_rejects_invalid_formula(): void
    {
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
            'pagamento' => [
                'valores' => [
                    ['tipo' => 'SD', 'valor' => 1, 'data_liberacao' => '2026-04-05'],
                ],
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pagamento.valores']);
    }

    public function test_store_rejects_when_pagamento_valores_has_no_sd(): void
    {
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
            'pagamento' => [
                'valor_frete' => 7100,
                'valores' => [
                    ['tipo' => 'AD', 'valor' => 6500, 'data_liberacao' => '2026-04-05'],
                    ['tipo' => 'AD1', 'valor' => 600, 'data_liberacao' => '2026-04-05'],
                ],
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pagamento.valores']);
    }

    public function test_store_rejects_when_more_than_three_carretas_are_sent(): void
    {
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
            'veiculo' => [
                'placa' => 'LXJ4J09',
                'rntrc' => '055851544',
                'carretas' => [
                    ['placa' => 'AWJ9E50', 'rntrc' => '055851544'],
                    ['placa' => 'BRA1A11', 'rntrc' => '055851544'],
                    ['placa' => 'MSS2B22', 'rntrc' => '055851544'],
                    ['placa' => 'QWE3C33', 'rntrc' => '055851544'],
                ],
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['veiculo.carretas']);
    }

    public function test_store_rejects_duplicate_cte_for_same_contratante(): void
    {
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload)
            ->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ciot já existente para o número do CT-e.');
    }

    public function test_store_allows_tipo_viagem_1_with_same_plate_as_open_ciot(): void
    {
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $segundoPayload = $this->basePayload([
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'documento' => [
                'tipo' => 'CTE',
                'numero' => '12346',
                'serie' => '1',
            ],
            'cte' => [
                'numero' => '12346',
                'serie' => '1',
            ],
            'nfe' => [
                'numero' => '12346',
                'serie' => '1',
            ],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload)
            ->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $segundoPayload);

        $response->assertCreated()
            ->assertJsonPath('data.tipo_operacao', 'PADRAO');
    }

    public function test_store_allows_second_tipo_viagem_3_for_same_contratante_contratado_and_vehicle(): void
    {
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $segundoPayload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'documento' => [
                'tipo' => 'CTE',
                'numero' => '12346',
                'serie' => '1',
            ],
            'cte' => [
                'numero' => '12346',
                'serie' => '1',
            ],
            'nfe' => [
                'numero' => '12346',
                'serie' => '1',
            ],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload)
            ->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $segundoPayload);

        $response->assertCreated()
            ->assertJsonPath('data.tipo_operacao', 'TAC_AGREGADO');
    }

    public function test_store_rejects_third_tipo_viagem_3_for_same_contratante_contratado_and_vehicle(): void
    {
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payloadBase = [
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ];

        $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload($payloadBase))
            ->assertCreated();

        $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload(array_replace_recursive($payloadBase, [
            'documento' => [
                'tipo' => 'CTE',
                'numero' => '12346',
                'serie' => '1',
            ],
            'cte' => [
                'numero' => '12346',
                'serie' => '1',
            ],
            'nfe' => [
                'numero' => '12346',
                'serie' => '1',
            ],
        ])))->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload(array_replace_recursive($payloadBase, [
            'documento' => [
                'tipo' => 'CTE',
                'numero' => '12347',
                'serie' => '1',
            ],
            'cte' => [
                'numero' => '12347',
                'serie' => '1',
            ],
            'nfe' => [
                'numero' => '12347',
                'serie' => '1',
            ],
        ])));

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Existe conflito de veiculos em CIOTs abertos.');
    }

    public function test_store_rejects_tipo_viagem_3_with_vehicle_conflict_from_other_contratante(): void
    {
        $this->fakeAnttSuccessFlow();

        $primeiroContratante = $this->createTransportadora('TRANSPORTADORA A', '10280806000199', '12345678');
        $segundoContratante = $this->createTransportadora('TRANSPORTADORA B', '55555555000155', '87654321');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $primeiroToken = $this->issueCiotIntegrationToken($primeiroContratante['uuid'], $produtoUuid);
        $segundoToken = $this->issueCiotIntegrationToken($segundoContratante['uuid'], $produtoUuid);

        $primeiroPayload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'cpf_cnpj_emitente' => $primeiroContratante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $segundoPayload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'cpf_cnpj_emitente' => $segundoContratante['cpf_cnpj'],
            'documento' => [
                'tipo' => 'CTE',
                'numero' => '12346',
                'serie' => '1',
            ],
            'cte' => [
                'numero' => '12346',
                'serie' => '1',
            ],
            'nfe' => [
                'numero' => '12346',
                'serie' => '1',
            ],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $this->withHeader('Authorization', 'Bearer '.$primeiroToken['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $primeiroPayload)
            ->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$segundoToken['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $segundoPayload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Existe conflito de veiculos em CIOTs abertos.');
    }

    public function test_store_rejects_tipo_viagem_3_with_pending_previous_ciot(): void
    {
        $this->fakeAnttSuccessFlow();

        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $token = $this->issueCiotIntegrationToken($contractante['uuid'], $produtoUuid);

        $payload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'data_fim' => '2026-03-01',
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $payload)
            ->assertCreated();

        $response = $this->withHeader('Authorization', 'Bearer '.$token['plain_text_token'])
            ->postJson('/api/lancamento/ciot', $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'documento' => [
                'tipo' => 'CTE',
                'numero' => '12346',
                'serie' => '1',
            ],
            'cte' => [
                'numero' => '12346',
                'serie' => '1',
            ],
            'nfe' => [
                'numero' => '12346',
                'serie' => '1',
            ],
            'cpf_cnpj_emitente' => $contractante['cpf_cnpj'],
            'destinatario' => [
                'cpf_cnpj' => null,
                'nome' => null,
            ],
            'codigo_municipio_origem' => null,
            'codigo_municipio_destino' => null,
            'mercadoria' => [
                'ncm' => null,
                'peso_carga' => null,
                'valor' => 1000,
            ],
            'contratado' => [
                'cpf_cnpj' => '33759036000102',
                'nome' => 'FROTISTA TESTE',
                'rntrc' => '055851544',
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]));

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Nao pode haver CIOT pendente anterior para o mesmo contratado + contratante.');
    }

    private function fakeAnttSuccessFlow(): void
    {
        Http::fake([
            'https://antt.test/ConsultarSituacaoTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Transportador validado.',
            ], 200),
            'https://antt.test/ConsultarFrotaTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Frota validada.',
            ], 200),
            'https://antt.test/DeclaracaoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '110',
                'CodigoVerificador' => '4321',
                'Protocolo' => 'PROTOCOLO-123',
                'Mensagem' => 'Declaracao realizada com sucesso.',
            ], 200),
        ]);
    }

    private function fakeAnttTransportadorError(): void
    {
        Http::fake([
            'https://antt.test/ConsultarSituacaoTransportador' => Http::response([
                'CodigoResposta' => '301',
                'Mensagem' => 'Transportador invalido na ANTT.',
            ], 200),
            'https://antt.test/ConsultarFrotaTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Frota validada.',
            ], 200),
            'https://antt.test/DeclaracaoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '110',
                'CodigoVerificador' => '4321',
                'Protocolo' => 'PROTOCOLO-123',
            ], 200),
        ]);
    }

    private function fakeAnttFrotaError(): void
    {
        Http::fake([
            'https://antt.test/ConsultarSituacaoTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Transportador validado.',
            ], 200),
            'https://antt.test/ConsultarFrotaTransportador' => Http::response([
                'CodigoResposta' => '301',
                'Mensagem' => 'Frota invalida na ANTT.',
            ], 200),
            'https://antt.test/DeclaracaoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '110',
                'CodigoVerificador' => '4321',
                'Protocolo' => 'PROTOCOLO-123',
            ], 200),
        ]);
    }

    private function fakeAnttDeclaracaoError(): void
    {
        Http::fake([
            'https://antt.test/ConsultarSituacaoTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Transportador validado.',
            ], 200),
            'https://antt.test/ConsultarFrotaTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Frota validada.',
            ], 200),
            'https://antt.test/DeclaracaoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '301',
                'Mensagem' => 'Erro de negocio ANTT.',
            ], 200),
        ]);
    }

    private function fakeAnttSuccessFlowWithCancel(): void
    {
        Http::fake([
            'https://antt.test/ConsultarSituacaoTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Transportador validado.',
            ], 200),
            'https://antt.test/ConsultarFrotaTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Frota validada.',
            ], 200),
            'https://antt.test/DeclaracaoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '110',
                'CodigoVerificador' => '4321',
                'Protocolo' => 'PROTOCOLO-123',
                'Mensagem' => 'Declaracao realizada com sucesso.',
            ], 200),
            'https://antt.test/CancelamentoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '110',
                'Protocolo' => 'PROTOCOLO-CANCEL-123',
                'Mensagem' => 'Cancelamento realizado com sucesso.',
            ], 200),
        ]);
    }

    private function fakeAnttCancelError(): void
    {
        Http::fake([
            'https://antt.test/CancelamentoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '301',
                'Mensagem' => 'Erro no cancelamento ANTT.',
            ], 200),
        ]);
    }

    private function fakeAnttSuccessFlowWithClose(): void
    {
        Http::fake([
            'https://antt.test/ConsultarSituacaoTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Transportador validado.',
            ], 200),
            'https://antt.test/ConsultarFrotaTransportador' => Http::response([
                'CodigoResposta' => '111',
                'Mensagem' => 'Frota validada.',
            ], 200),
            'https://antt.test/DeclaracaoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '110',
                'CodigoVerificador' => '4321',
                'Protocolo' => 'PROTOCOLO-123',
                'Mensagem' => 'Declaracao realizada com sucesso.',
            ], 200),
            'https://antt.test/EncerramentoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '110',
                'Protocolo' => 'PROTOCOLO-CLOSE-123',
                'Mensagem' => 'Encerramento realizado com sucesso.',
            ], 200),
        ]);
    }

    private function fakeAnttCloseError(): void
    {
        Http::fake([
            'https://antt.test/EncerramentoOperacaoTransporte' => Http::response([
                'CodigoResposta' => '301',
                'Mensagem' => 'Erro no encerramento ANTT.',
            ], 200),
        ]);
    }

    private function ensureSystemLogsTable(): void
    {
        if (Schema::hasTable('system_logs')) {
            return;
        }

        Schema::create('system_logs', function (Blueprint $table) {
            $table->id();
            $table->string('model')->index();
            $table->string('table_name')->index();
            $table->uuid('row_uuid')->nullable()->index();
            $table->string('operation', 20);
            $table->uuid('user_id')->nullable()->index();
            $table->string('user_name')->nullable();
            $table->string('route')->nullable();
            $table->string('route_name')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->timestamps();
        });
    }

    private function ensureIntegracaoAuditoriasTable(): void
    {
        if (Schema::hasTable('integracao_auditorias')) {
            return;
        }

        Schema::create('integracao_auditorias', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('produto_codigo', 60)->nullable()->index();
            $table->string('ability', 120)->nullable();
            $table->string('http_method', 12)->nullable();
            $table->string('route')->nullable()->index();
            $table->string('route_name')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('auth_mode', 40)->nullable();
            $table->text('bearer_token')->nullable();
            $table->uuid('integracao_token_uuid')->nullable()->index();
            $table->uuid('user_uuid')->nullable();
            $table->uuid('lancamento_uuid')->nullable()->index();
            $table->jsonb('query_params_json')->nullable();
            $table->jsonb('request_body_json')->nullable();
            $table->jsonb('integration_request_json')->nullable();
            $table->jsonb('integration_response_json')->nullable();
            $table->jsonb('api_response_json')->nullable();
            $table->string('final_status', 20)->nullable()->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('message')->nullable();
            $table->string('exception_class')->nullable();
            $table->string('protocolo_externo', 120)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    private function latestRequestEntryLog(): SystemLog
    {
        return SystemLog::query()
            ->where('operation', 'request_entry')
            ->where('table_name', 'lancamento.integracao_request')
            ->orderByDesc('id')
            ->firstOrFail();
    }

    private function latestIntegrationAudit(): IntegracaoAuditoria
    {
        return IntegracaoAuditoria::query()
            ->orderByDesc('id')
            ->firstOrFail();
    }
}
