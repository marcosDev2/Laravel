<?php

namespace Tests\Feature\Lancamento\Ciot;

use App\Models\Lancamento\IntegracaoAcesso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Lancamento\Ciot\Concerns\CreatesCiotDomainData;
use Tests\TestCase;

class CiotControllerTest extends TestCase
{
    use CreatesCiotDomainData;
    use RefreshDatabase;

    public function test_store_emits_ciot_via_sanctum_and_persists_aggregate(): void
    {
        $user = $this->createUser();
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');
        $motorista = $this->createMotorista('VINICIUS WILLIAN RAMIRES', '08232942185');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $acesso = $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
            'motorista' => [
                'cpf' => $motorista['cpf'],
                'nome' => $motorista['nome'],
                'celular' => '67999729033',
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.lancamento_item_uuids.0', fn ($value) => is_string($value) && $value !== '')
            ->assertJsonPath('data.tipo_operacao', 'PADRAO');

        $lancamentoUuid = $response->json('data.lancamento_uuid');
        $itemUuids = $response->json('data.lancamento_item_uuids');

        $this->assertDatabaseHas('lancamento.lancamento', [
            'uuid' => $lancamentoUuid,
            'numero_doc' => '12345',
        ]);

        $this->assertCount(3, $itemUuids);
        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuids[0],
            'lancamento_uuid' => $lancamentoUuid,
            'transportadora_uuid' => $contratado['uuid'],
            'empresa_uuid' => $emitente['empresa_uuid'],
            'peso_chegada' => null,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_informacoes_saldo', [
            'lancamento_uuid' => $lancamentoUuid,
            'peso_inicio' => '90000.000',
            'calculado_integracao' => true,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_ciot', [
            'lancamento_uuid' => $lancamentoUuid,
            'integracao_acesso_uuid' => $acesso['uuid'],
            'contratante_transportadora_uuid' => $contractante['uuid'],
            'contratante_rntrc' => '12345678',
            'tipo_operacao' => 'PADRAO',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_motorista', [
            'lancamento_uuid' => $lancamentoUuid,
            'motorista_pessoa_uuid' => $motorista['uuid'],
            'cpf' => $motorista['cpf'],
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_detalhado_referencia_documental', [
            'lancamento_uuid' => $lancamentoUuid,
            'tipo_referencia' => 'DOCUMENTO',
            'numero' => '12345',
            'serie' => '1',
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

    public function test_store_emits_ciot_via_simple_integration_token(): void
    {
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $acesso = $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);
        $token = $this->issueIntegracaoToken($acesso['uuid']);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.tipo_operacao', 'PADRAO');
    }

    public function test_store_rejects_revoked_integration_token(): void
    {
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $acesso = $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);
        $token = $this->issueIntegracaoToken($acesso['uuid']);

        IntegracaoAcesso::query()->where('uuid', $acesso['uuid'])->firstOrFail()->tokens()->delete();

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Token invalido.');
    }

    public function test_store_rejects_inactive_integration_access_token(): void
    {
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $acesso = $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']], ['contratante_rntrc' => '12345678'], false);
        $token = $this->issueIntegracaoToken($acesso['uuid']);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Acesso de integracao inativo.');
    }

    public function test_store_rejects_integration_token_without_required_ability(): void
    {
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $acesso = $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);
        $token = $this->issueIntegracaoToken($acesso['uuid'], ['lancamento.ciot.read']);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Token sem acesso permitido para esta rota.');
    }

    public function test_store_rejects_integration_token_from_other_product(): void
    {
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProduto('OUTRO', 'OUTRO');
        $this->createTiposDocumento();
        $acesso = $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);
        $token = $this->issueIntegracaoToken($acesso['uuid'], ['lancamento.ciot.store']);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('message', 'Token sem acesso ao produto solicitado.');
    }

    public function test_store_rejects_invalid_formula(): void
    {
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');
        $user = $this->createUser('formula@example.com');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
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

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pagamento.valores']);
    }

    public function test_store_rejects_when_pagamento_valores_has_no_sd(): void
    {
        $user = $this->createUser('sem-sd@example.com');
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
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

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pagamento.valores']);
    }

    public function test_store_rejects_when_more_than_three_carretas_are_sent(): void
    {
        $user = $this->createUser('carretas@example.com');
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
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

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['veiculo.carretas']);
    }

    public function test_store_rejects_duplicate_cte_for_same_contratante(): void
    {
        $user = $this->createUser('duplicate@example.com');
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);

        $payload = $this->basePayload([
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
            'contratado' => [
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'ETC',
                'celular' => '6798400153',
            ],
        ]);

        $this->actingAs($user, 'sanctum')->postJson('/api/lancamento/ciot', $payload)->assertCreated();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ciot já existente para o número do CT-e.');
    }

    public function test_store_rejects_tipo_viagem_3_with_pending_previous_ciot(): void
    {
        $user = $this->createUser('tipo3@example.com');
        $emitente = $this->createEmpresa('EMITENTE CIOT', '10280806000134');
        $contractante = $this->createTransportadora('TRANSPORTADORA TOKEN', '10280806000199', '12345678');
        $contratado = $this->createTransportadora('FROTISTA TESTE', '33759036000102', '055851544');

        $this->createEstadoEIdentificadoresMunicipio();
        $produtoUuid = $this->createProdutoCiot();
        $this->createTiposDocumento();
        $this->createIntegracaoAcesso($contractante['uuid'], $produtoUuid, [$emitente['empresa_uuid']]);

        $payload = $this->basePayload([
            'tipo_viagem' => 3,
            'data_inicio' => null,
            'cpf_cnpj_emitente' => $emitente['cpf_cnpj'],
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
                'cpf_cnpj' => $contratado['cpf_cnpj'],
                'nome' => $contratado['nome'],
                'rntrc' => $contratado['rntrc'],
                'categoria' => 'TAC',
                'celular' => '6798400153',
            ],
        ]);

        $this->actingAs($user, 'sanctum')->postJson('/api/lancamento/ciot', $payload)->assertCreated();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/lancamento/ciot', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Nao pode haver CIOT pendente anterior para o mesmo contratado + contratante.');
    }
}
