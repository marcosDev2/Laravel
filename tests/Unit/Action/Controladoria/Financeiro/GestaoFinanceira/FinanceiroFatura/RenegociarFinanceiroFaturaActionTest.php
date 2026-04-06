<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\RenegociarFinanceiroFaturaAction;
use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class RenegociarFinanceiroFaturaActionTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_execute_renegociates_multiple_open_invoices_successfully(): void
    {
        Carbon::setTestNow('2026-04-01 10:20:30');

        $faturaA = $this->makeFatura([
            'uuid' => 'a2e87207-b899-4bd5-a6f9-51c8bc8f8b5a',
            'valor' => 100,
            'observacao' => 'Fatura A',
        ]);
        $faturaB = $this->makeFatura([
            'uuid' => '2138dcf9-e6fd-4f27-95ac-97e1c580368e',
            'valor' => 200,
            'observacao' => 'Fatura B',
        ]);

        $repository = Mockery::mock(FinanceiroFaturaRepository::class);
        $repository->shouldReceive('findByUuidsForUpdate')
            ->once()
            ->with([$faturaA->uuid, $faturaB->uuid])
            ->andReturn(collect([$faturaA, $faturaB]));
        $repository->shouldReceive('reserveParcelamentoSerial')
            ->once()
            ->andReturn(90210);
        $repository->shouldReceive('update')
            ->twice()
            ->andReturnUsing(function (FinanceiroFatura $fatura, array $attributes) {
                $fatura->forceFill($attributes);
                return $fatura;
            });
        $repository->shouldReceive('create')
            ->twice()
            ->andReturnUsing(function (array $attributes) {
                $fatura = new FinanceiroFatura();
                $fatura->forceFill($attributes);
                $fatura->exists = true;

                return $fatura;
            });

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new RenegociarFinanceiroFaturaAction($repository);

        $response = $action->execute([
            'faturas' => [$faturaA->uuid, $faturaB->uuid],
            'taxa' => 10,
            'multa' => 5,
            'desconto' => 15,
            'parcelas' => [
                ['data_vencimento' => '2026-05-10', 'valor' => 160, 'observacao' => 'Reneg parcela 1'],
                ['data_vencimento' => '2026-06-10', 'valor' => 160],
            ],
        ]);

        $this->assertSame('2026-04-01 10:20:30', $response['data']['data_renegociacao']);
        $this->assertSame(300.0, $response['data']['saldo_original']);
        $this->assertSame(320.0, $response['data']['total_renegociado']);
        $this->assertCount(2, $response['data']['faturas_antigas']);
        $this->assertCount(2, $response['data']['faturas_novas']);

        $renegociacaoUuid = $response['data']['renegociacao_uuid'];
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $renegociacaoUuid);

        $faturaAntiga = $response['data']['faturas_antigas'][0];
        $this->assertTrue($faturaAntiga['renegociada']);
        $this->assertSame('P', $faturaAntiga['status']);
        $this->assertSame('2026-04-01', $faturaAntiga['data_baixa']);
        $this->assertStringContainsString("[RENEGOCIACAO_UUID:{$renegociacaoUuid}]", $faturaAntiga['observacao']);
        $this->assertStringContainsString('[TAXA:10.00%][MULTA:5.00][DESCONTO:15.00]', $faturaAntiga['observacao']);

        $faturaNova = $response['data']['faturas_novas'][0];
        $this->assertFalse($faturaNova['renegociada']);
        $this->assertSame('A', $faturaNova['status']);
        $this->assertSame(90210, $faturaNova['parcelamento_serial']);
        $this->assertStringContainsString("[ORIGEM_RENEGOCIACAO_UUID:{$renegociacaoUuid}]", $faturaNova['observacao']);
    }

    public function test_execute_throws_when_any_invoice_is_paid(): void
    {
        $fatura = $this->makeFatura([
            'uuid' => '5cebd2da-6bd7-41a9-af68-5f0b9f7d0665',
            'status' => FaturaStatus::PAGA,
        ]);

        $repository = Mockery::mock(FinanceiroFaturaRepository::class);
        $repository->shouldReceive('findByUuidsForUpdate')
            ->once()
            ->andReturn(collect([$fatura]));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new RenegociarFinanceiroFaturaAction($repository);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Não é permitido renegociar fatura paga.');

        $action->execute([
            'faturas' => [$fatura->uuid],
            'taxa' => 0,
            'multa' => 0,
            'desconto' => 0,
            'parcelas' => [
                ['data_vencimento' => '2026-05-10', 'valor' => 50],
            ],
        ]);
    }

    public function test_execute_throws_when_any_uuid_does_not_exist(): void
    {
        $fatura = $this->makeFatura([
            'uuid' => 'ee14757e-fca7-4f63-bf81-4e5c1430ee5f',
        ]);

        $repository = Mockery::mock(FinanceiroFaturaRepository::class);
        $repository->shouldReceive('findByUuidsForUpdate')
            ->once()
            ->andReturn(collect([$fatura]));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new RenegociarFinanceiroFaturaAction($repository);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Uma ou mais faturas informadas não foram encontradas.');

        $action->execute([
            'faturas' => [$fatura->uuid, 'b3c93a1d-d575-4454-a835-a577d62ee17f'],
            'taxa' => 0,
            'multa' => 0,
            'desconto' => 0,
            'parcelas' => [
                ['data_vencimento' => '2026-05-10', 'valor' => 100],
            ],
        ]);
    }

    public function test_execute_throws_when_context_is_different(): void
    {
        $faturaA = $this->makeFatura([
            'uuid' => 'cc0a359a-d483-4507-a6db-8e6dd6939f6a',
            'pessoa_uuid' => '6f227ca7-9e6d-4b28-8f9d-a4e740f20509',
        ]);
        $faturaB = $this->makeFatura([
            'uuid' => '5ed56a51-0224-45dc-b66f-78e4a7407b2e',
            'pessoa_uuid' => '07e47377-a6cb-4dd2-8cf4-f448f8dbde4a',
        ]);

        $repository = Mockery::mock(FinanceiroFaturaRepository::class);
        $repository->shouldReceive('findByUuidsForUpdate')
            ->once()
            ->andReturn(collect([$faturaA, $faturaB]));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new RenegociarFinanceiroFaturaAction($repository);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('As faturas informadas não possuem o mesmo contexto para renegociação.');

        $action->execute([
            'faturas' => [$faturaA->uuid, $faturaB->uuid],
            'taxa' => 0,
            'multa' => 0,
            'desconto' => 0,
            'parcelas' => [
                ['data_vencimento' => '2026-05-10', 'valor' => 200],
            ],
        ]);
    }

    public function test_execute_throws_when_parcelas_total_is_different_from_total_renegociado(): void
    {
        $fatura = $this->makeFatura([
            'uuid' => '89b08086-2f03-4b31-b8fc-4bddf5d2c674',
            'valor' => 100,
        ]);

        $repository = Mockery::mock(FinanceiroFaturaRepository::class);
        $repository->shouldReceive('findByUuidsForUpdate')
            ->once()
            ->andReturn(collect([$fatura]));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new RenegociarFinanceiroFaturaAction($repository);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('A soma das parcelas deve ser igual ao total renegociado.');

        $action->execute([
            'faturas' => [$fatura->uuid],
            'taxa' => 10,
            'multa' => 5,
            'desconto' => 0,
            'parcelas' => [
                ['data_vencimento' => '2026-05-10', 'valor' => 100],
            ],
        ]);
    }

    private function makeFatura(array $overrides = []): FinanceiroFatura
    {
        $fatura = new FinanceiroFatura();
        $fatura->forceFill(array_merge([
            'uuid' => '3f0f21db-fcae-462c-b3d8-fd3f93bd23ba',
            'empresa_uuid' => 'c75666e5-9953-48f3-8b6a-b79f38a4626e',
            'pessoa_uuid' => '88042151-43a3-4c34-a083-37c7f50ce8c9',
            'historico_uuid' => '7c46c040-b817-4f97-a00f-4e9fb5f7ef14',
            'categoria_financeira_uuid' => '23fd5e72-572a-4dd4-ba08-4f4ff205f015',
            'centro_custo_uuid' => '30dca842-a8de-414a-b451-fd3f1d5a9c2d',
            'conta_fluxo_uuid' => '61ebc7c8-98d8-49e1-af2d-a97d05634346',
            'status_fatura_personalizado_uuid' => '44a0d005-289a-4456-a254-40de04b11e50',
            'tipo' => 0,
            'documento' => 'DOC-001',
            'serie' => 'A',
            'emissao' => '2026-03-01',
            'lancamento' => '2026-03-01',
            'vencimento' => '2026-04-01',
            'numero_parcela' => 1,
            'total_parcelas' => 1,
            'valor' => 100,
            'observacao' => null,
            'status' => FaturaStatus::ABERTA,
            'adiantamento' => false,
            'renegociada' => false,
            'parcelamento_serial' => 111,
        ], $overrides));
        $fatura->exists = true;

        return $fatura;
    }
}
