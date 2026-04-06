<?php

namespace Tests\Feature\Controladoria;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\RenegociarFinanceiroFaturaAction;
use Mockery;
use Tests\TestCase;

class FinanceiroFaturaRenegociacaoEndpointTest extends TestCase
{
    public function test_renegociacao_endpoint_returns_422_when_payload_is_invalid(): void
    {
        $response = $this->postJson('/api/controladoria/financeiro/financeiro-faturas/renegociacoes', [
            'faturas' => [],
            'taxa' => -1,
            'multa' => -1,
            'desconto' => -1,
            'parcelas' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'faturas',
                'taxa',
                'multa',
                'desconto',
                'parcelas',
            ]);
    }

    public function test_renegociacao_endpoint_returns_201_with_action_payload(): void
    {
        $payload = [
            'faturas' => [
                '0736f03a-9b09-4feb-b8d0-fa5a71193ccd',
                '2043caf6-0ef6-414a-8ff9-2c43bcfd5846',
            ],
            'taxa' => 10,
            'multa' => 5,
            'desconto' => 15,
            'parcelas' => [
                [
                    'data_vencimento' => '2026-05-10',
                    'valor' => 160,
                    'observacao' => 'Parcela 1',
                ],
                [
                    'data_vencimento' => '2026-06-10',
                    'valor' => 160,
                ],
            ],
        ];

        $expected = [
            'data' => [
                'renegociacao_uuid' => 'f3035fd7-4333-498c-9f57-6707e45e89d9',
                'data_renegociacao' => '2026-04-01 10:00:00',
                'saldo_original' => 300.00,
                'taxa' => 10.00,
                'multa' => 5.00,
                'desconto' => 15.00,
                'total_renegociado' => 320.00,
                'faturas_antigas' => [],
                'faturas_novas' => [],
            ],
        ];

        $mock = Mockery::mock(RenegociarFinanceiroFaturaAction::class);
        $mock->shouldReceive('execute')
            ->once()
            ->with($payload)
            ->andReturn($expected);
        $this->app->instance(RenegociarFinanceiroFaturaAction::class, $mock);

        $response = $this->postJson('/api/controladoria/financeiro/financeiro-faturas/renegociacoes', $payload);

        $response->assertStatus(201)
            ->assertExactJson($expected);
    }
}
