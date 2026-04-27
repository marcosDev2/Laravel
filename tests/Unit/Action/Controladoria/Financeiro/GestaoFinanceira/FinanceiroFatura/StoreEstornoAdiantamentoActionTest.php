<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\StoreEstornoAdiantamentoAction;
use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoBaixaFinanceiroFaturaService;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class StoreEstornoAdiantamentoActionTest extends TestCase
{
    public function test_execute_estorna_baixa_direta_e_reverte_contabilizacao_quando_nao_ha_adiantamento_nem_ajustes(): void
    {
        $fatura = new FinanceiroFatura();
        $fatura->forceFill([
            'uuid' => 'fatura-baixa-uuid',
            'valor' => 100.0,
            'valor_baixa' => 100.0,
            'status' => FaturaStatus::PAGA,
            'data_baixa' => '2026-04-22',
            'juros' => null,
            'multa' => null,
            'desconto' => null,
        ]);
        $fatura->exists = true;

        $repository = Mockery::mock(FinanceiroFaturaRepository::class);
        $repository->shouldReceive('findByUuidOrFail')
            ->once()
            ->with('fatura-baixa-uuid')
            ->andReturn($fatura);
        $repository->shouldReceive('findFaturaFilhaPorOrigem')
            ->once()
            ->with($fatura)
            ->andReturn(null);
        $repository->shouldReceive('findFaturaRemanescenteParcial')
            ->once()
            ->with($fatura)
            ->andReturn(null);
        $repository->shouldReceive('getConsumosLiquidosPorFaturaBaixa')
            ->once()
            ->with('fatura-baixa-uuid')
            ->andReturn(collect());
        $repository->shouldReceive('update')
            ->once()
            ->with($fatura, Mockery::on(function (array $payload): bool {
                return $payload['status'] === FaturaStatus::ABERTA
                    && $payload['data_baixa'] === null
                    && $payload['valor_baixa'] === null;
            }))
            ->andReturnUsing(function (FinanceiroFatura $model, array $payload) {
                $model->forceFill($payload);
                return $model;
            });

        $contabilizacao = Mockery::mock(ContabilizacaoBaixaFinanceiroFaturaService::class);
        $contabilizacao->shouldReceive('estornarBaixaDireta')
            ->once()
            ->with($fatura, 100.0);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new StoreEstornoAdiantamentoAction($repository, $contabilizacao);

        $result = $action->execute([
            'financeiro_fatura_baixa_uuid' => 'fatura-baixa-uuid',
        ]);

        $this->assertSame('baixa_direta', $result['data']['tipo_estorno']);
        $this->assertSame('A', $result['data']['fatura_baixa_status']);
        $this->assertNull($result['data']['fatura_baixa_valor_baixa']);
    }
}
