<?php

namespace Tests\Feature\Controladoria;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\CreatePrevisaoDespesaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\EfetivarPrevisaoDespesaCompetenciaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\ShowPrevisaoDespesaAction;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesa;
use Mockery;
use Tests\TestCase;

class PrevisaoDespesaEndpointsTest extends TestCase
{
    public function test_store_endpoint_returns_422_when_payload_is_invalid(): void
    {
        $response = $this->postJson('/api/controladoria/financeiro/previsoes-despesas', [
            'pessoa_uuid' => 'invalid',
            'documento' => 'DOC-001',
            'serie' => 'A1',
            'quantidade_meses' => 0,
            'valor_previsto' => -1,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'pessoa_uuid',
                'historico_uuid',
                'categoria_financeira_uuid',
                'centro_custo_uuid',
                'conta_fluxo_uuid',
                'data_inicial_vencimento',
                'documento',
                'serie',
                'quantidade_meses',
                'valor_previsto',
            ]);
    }

    public function test_store_endpoint_returns_201_with_show_payload(): void
    {
        $payload = [
            'pessoa_uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b90',
            'historico_uuid' => '75434fd4-8628-4d4f-8acb-f7f00d92ca03',
            'categoria_financeira_uuid' => '953b15cc-8371-4682-8bb9-1f2be35de4e0',
            'centro_custo_uuid' => '6d5f945e-8afb-4f37-8724-28c97aef9ecf',
            'conta_fluxo_uuid' => 'bfce64ef-24e5-4af0-ad3a-112dbfc49bf9',
            'descricao' => 'Despesa recorrente de manutenção',
            'tempo_indefinido' => false,
            'data_inicial_vencimento' => '2026-05-31',
            'quantidade_meses' => 3,
            'valor_previsto' => 500.25,
        ];

        $previsao = new PrevisaoDespesa();
        $previsao->uuid = 'f3035fd7-4333-498c-9f57-6707e45e89d9';

        $expected = [
            'data' => [
                'uuid' => $previsao->uuid,
                'pessoa_uuid' => $payload['pessoa_uuid'],
                'empresa_uuid' => '11111111-1111-1111-1111-111111111111',
                'historico_uuid' => $payload['historico_uuid'],
                'categoria_financeira_uuid' => $payload['categoria_financeira_uuid'],
                'centro_custo_uuid' => $payload['centro_custo_uuid'],
                'conta_fluxo_uuid' => $payload['conta_fluxo_uuid'],
                'status_fatura_personalizado_uuid' => null,
                'descricao' => $payload['descricao'],
                'documento' => null,
                'serie' => null,
                'observacao' => null,
                'tempo_indefinido' => false,
                'data_inicial_vencimento' => '2026-05-31',
                'quantidade_meses' => 3,
                'valor_previsto' => 500.25,
                'status' => 'A',
                'created_at' => null,
                'updated_at' => null,
                'competencias' => [],
            ],
        ];

        $createMock = Mockery::mock(CreatePrevisaoDespesaAction::class);
        $createMock->shouldReceive('execute')
            ->once()
            ->with($payload)
            ->andReturn($previsao);
        $this->app->instance(CreatePrevisaoDespesaAction::class, $createMock);

        $showMock = Mockery::mock(ShowPrevisaoDespesaAction::class);
        $showMock->shouldReceive('execute')
            ->once()
            ->with($previsao->uuid)
            ->andReturn($expected);
        $this->app->instance(ShowPrevisaoDespesaAction::class, $showMock);

        $response = $this->postJson('/api/controladoria/financeiro/previsoes-despesas', $payload);

        $response->assertStatus(201)
            ->assertExactJson($expected);
    }

    public function test_store_endpoint_allows_missing_quantidade_meses_when_tempo_indefinido_is_true(): void
    {
        $payload = [
            'pessoa_uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b90',
            'historico_uuid' => '75434fd4-8628-4d4f-8acb-f7f00d92ca03',
            'categoria_financeira_uuid' => '953b15cc-8371-4682-8bb9-1f2be35de4e0',
            'centro_custo_uuid' => '6d5f945e-8afb-4f37-8724-28c97aef9ecf',
            'conta_fluxo_uuid' => 'bfce64ef-24e5-4af0-ad3a-112dbfc49bf9',
            'descricao' => 'Conta de água',
            'tempo_indefinido' => true,
            'data_inicial_vencimento' => '2026-05-31',
            'valor_previsto' => 220.10,
        ];

        $previsao = new PrevisaoDespesa();
        $previsao->uuid = '90b21cf7-2dfe-47e2-bf4d-7b7f38d15454';

        $expected = [
            'data' => [
                'uuid' => $previsao->uuid,
                'tempo_indefinido' => true,
                'quantidade_meses' => 12,
            ],
        ];

        $createMock = Mockery::mock(CreatePrevisaoDespesaAction::class);
        $createMock->shouldReceive('execute')
            ->once()
            ->with($payload)
            ->andReturn($previsao);
        $this->app->instance(CreatePrevisaoDespesaAction::class, $createMock);

        $showMock = Mockery::mock(ShowPrevisaoDespesaAction::class);
        $showMock->shouldReceive('execute')
            ->once()
            ->with($previsao->uuid)
            ->andReturn($expected);
        $this->app->instance(ShowPrevisaoDespesaAction::class, $showMock);

        $response = $this->postJson('/api/controladoria/financeiro/previsoes-despesas', $payload);

        $response->assertStatus(201)
            ->assertExactJson($expected);
    }

    public function test_update_endpoint_returns_422_when_documento_or_serie_are_informed(): void
    {
        $response = $this->putJson('/api/controladoria/financeiro/previsoes-despesas/teste-uuid', [
            'pessoa_uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b90',
            'historico_uuid' => '75434fd4-8628-4d4f-8acb-f7f00d92ca03',
            'categoria_financeira_uuid' => '953b15cc-8371-4682-8bb9-1f2be35de4e0',
            'centro_custo_uuid' => '6d5f945e-8afb-4f37-8724-28c97aef9ecf',
            'conta_fluxo_uuid' => 'bfce64ef-24e5-4af0-ad3a-112dbfc49bf9',
            'documento' => 'DOC-001',
            'serie' => 'A1',
            'data_inicial_vencimento' => '2026-05-31',
            'quantidade_meses' => 3,
            'valor_previsto' => 500.25,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'documento',
                'serie',
            ]);
    }

    public function test_efetivacao_endpoint_returns_201_with_action_payload(): void
    {
        $competenciaUuid = '8b54bd66-3eee-44fa-ae74-805e927eba1d';
        $payload = [
            'data_emissao' => '2026-05-10',
            'valor' => 450.10,
            'documento' => 'NF-450',
            'serie' => '1',
        ];

        $expected = [
            'data' => [
                'previsao_uuid' => 'f3035fd7-4333-498c-9f57-6707e45e89d9',
                'competencia_uuid' => $competenciaUuid,
                'financeiro_fatura_uuid' => '2043caf6-0ef6-414a-8ff9-2c43bcfd5846',
                'status_competencia' => 'E',
                'data_emissao' => '2026-05-10',
                'data_vencimento' => '2026-05-31',
                'valor' => 450.10,
            ],
        ];

        $mock = Mockery::mock(EfetivarPrevisaoDespesaCompetenciaAction::class);
        $mock->shouldReceive('execute')
            ->once()
            ->with($competenciaUuid, $payload)
            ->andReturn($expected);
        $this->app->instance(EfetivarPrevisaoDespesaCompetenciaAction::class, $mock);

        $response = $this->postJson(
            "/api/controladoria/financeiro/previsoes-despesas/competencias/{$competenciaUuid}/efetivacoes",
            $payload
        );

        $response->assertStatus(201)
            ->assertExactJson($expected);
    }

    public function test_efetivacao_endpoint_returns_422_when_documento_or_serie_are_missing(): void
    {
        $competenciaUuid = '8b54bd66-3eee-44fa-ae74-805e927eba1d';

        $response = $this->postJson(
            "/api/controladoria/financeiro/previsoes-despesas/competencias/{$competenciaUuid}/efetivacoes",
            [
                'data_emissao' => '2026-05-10',
                'valor' => 450.10,
            ]
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'documento',
                'serie',
            ]);
    }
}
