<?php

namespace Tests\Feature\Controladoria;

use App\Actions\Controladoria\OperacaoPadraoEmpresa\GetResumoOperacaoPadraoEmpresaAction;
use App\Actions\Controladoria\OperacaoPadraoEmpresa\ReplicarOperacaoPadraoEmpresaAction;
use Mockery;
use Tests\TestCase;

class OperacaoPadraoEmpresaEndpointsTest extends TestCase
{
    public function test_resumo_por_empresa_endpoint_returns_action_payload(): void
    {
        $uuidPessoa = 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f';
        $expected = [
            'data' => [
                'uuid_pessoa' => $uuidPessoa,
                'empresa_nome' => 'Empresa Teste',
                'total_operacoes' => 2,
                'contas_debito' => [],
                'contas_credito' => [],
                'contas_fluxo' => [],
                'centros_de_custo' => [],
                'operacoes' => [],
            ],
        ];

        $mock = Mockery::mock(GetResumoOperacaoPadraoEmpresaAction::class);
        $mock->shouldReceive('execute')
            ->once()
            ->with($uuidPessoa)
            ->andReturn($expected);
        $this->app->instance(GetResumoOperacaoPadraoEmpresaAction::class, $mock);

        $response = $this->getJson("/api/controladoria/operacoes-padrao-empresas/resumo/{$uuidPessoa}");

        $response->assertStatus(200)
            ->assertExactJson($expected);
    }

    public function test_replicar_endpoint_returns_422_when_payload_is_invalid(): void
    {
        $response = $this->postJson('/api/controladoria/operacoes-padrao-empresas/replicar', [
            'uuid_pessoa_base' => 'invalid',
            'uuid_pessoa_destino' => 'invalid',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['uuid_pessoa_base', 'uuid_pessoa_destino']);
    }

    public function test_replicar_endpoint_returns_action_payload(): void
    {
        $payload = [
            'uuid_pessoa_base' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
            'uuid_pessoa_destino' => 'b4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
        ];

        $expected = [
            'data' => [
                'uuid_pessoa_base' => $payload['uuid_pessoa_base'],
                'empresa_base_nome' => 'Empresa Base',
                'uuid_pessoa_destino' => $payload['uuid_pessoa_destino'],
                'empresa_destino_nome' => 'Empresa Destino',
                'total_replicadas' => 1,
                'operacoes' => [
                    [
                        'acao' => 'criado',
                        'operacao_padrao_empresa_uuid' => 'f3035fd7-4333-498c-9f57-6707e45e89d9',
                        'operacao_padrao_uuid' => '8b54bd66-3eee-44fa-ae74-805e927eba1d',
                    ],
                ],
            ],
        ];

        $mock = Mockery::mock(ReplicarOperacaoPadraoEmpresaAction::class);
        $mock->shouldReceive('execute')
            ->once()
            ->with($payload)
            ->andReturn($expected);
        $this->app->instance(ReplicarOperacaoPadraoEmpresaAction::class, $mock);

        $response = $this->postJson('/api/controladoria/operacoes-padrao-empresas/replicar', $payload);

        $response->assertStatus(200)
            ->assertExactJson($expected);
    }
}
