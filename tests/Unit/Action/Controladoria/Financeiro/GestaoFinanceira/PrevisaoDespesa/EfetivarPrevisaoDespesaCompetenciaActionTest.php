<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\EfetivarPrevisaoDespesaCompetenciaAction;
use App\Enums\PrevisaoDespesaCompetenciaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesa;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesaCompetencia;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorHistoricoService;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class EfetivarPrevisaoDespesaCompetenciaActionTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_execute_effectivates_competencia_and_concludes_previsao_when_last_pending(): void
    {
        Carbon::setTestNow('2026-04-01 11:40:30');

        $previsao = new PrevisaoDespesa();
        $previsao->forceFill([
            'uuid' => 'f3035fd7-4333-498c-9f57-6707e45e89d9',
            'empresa_uuid' => '11111111-1111-1111-1111-111111111111',
            'pessoa_uuid' => '22222222-2222-2222-2222-222222222222',
            'historico_uuid' => '33333333-3333-3333-3333-333333333333',
            'categoria_financeira_uuid' => '44444444-4444-4444-4444-444444444444',
            'centro_custo_uuid' => '55555555-5555-5555-5555-555555555555',
            'conta_fluxo_uuid' => '66666666-6666-6666-6666-666666666666',
            'status_fatura_personalizado_uuid' => null,
            'observacao' => 'PREVISAO',
        ]);
        $previsao->exists = true;

        $competencia = new PrevisaoDespesaCompetencia();
        $competencia->forceFill([
            'uuid' => '8b54bd66-3eee-44fa-ae74-805e927eba1d',
            'previsao_despesa_uuid' => $previsao->uuid,
            'status' => PrevisaoDespesaCompetenciaStatus::PENDENTE,
            'data_vencimento' => '2026-05-31',
            'valor_previsto' => 450.10,
        ]);
        $competencia->setRelation('previsao', $previsao);
        $competencia->exists = true;

        $faturaRepo = Mockery::mock(FinanceiroFaturaRepository::class);
        $faturaRepo->shouldReceive('reserveParcelamentoSerial')
            ->once()
            ->andReturn(9991);
        $faturaRepo->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function (array $attributes): bool {
                return $attributes['documento'] === 'NF-450'
                    && $attributes['serie'] === '1'
                    && $attributes['valor'] === 450.10;
            }))
            ->andReturnUsing(function (array $attributes) {
                $fatura = new FinanceiroFatura();
                $fatura->forceFill($attributes);
                $fatura->exists = true;

                return $fatura;
            });

        $previsaoRepo = Mockery::mock(PrevisaoDespesaRepository::class);
        $previsaoRepo->shouldReceive('findCompetenciaByUuidForUpdateOrFail')
            ->once()
            ->with($competencia->uuid, ['previsao'])
            ->andReturn($competencia);
        $previsaoRepo->shouldReceive('findByUuidForUpdateOrFail')
            ->once()
            ->with($previsao->uuid)
            ->andReturn($previsao);
        $previsaoRepo->shouldReceive('updateCompetencia')
            ->once()
            ->andReturnUsing(function (PrevisaoDespesaCompetencia $model, array $attributes) {
                $model->forceFill($attributes);
                return $model;
            });
        $previsaoRepo->shouldReceive('countCompetenciasPendentes')
            ->once()
            ->with($previsao->uuid)
            ->andReturn(0);
        $previsaoRepo->shouldReceive('update')
            ->once()
            ->with($previsao, ['status' => 'C'])
            ->andReturn($previsao);

        $contabilizacaoService = Mockery::mock(ContabilizacaoPorHistoricoService::class);
        $contabilizacaoService->shouldReceive('contabilizar')
            ->once()
            ->with(Mockery::on(function (array $payload): bool {
                return $payload['documento'] === 'NF-450'
                    && $payload['valor'] === 450.10
                    && $payload['data_lancamento'] === '2026-05-10';
            }));

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new EfetivarPrevisaoDespesaCompetenciaAction(
            $previsaoRepo,
            $faturaRepo,
            $contabilizacaoService
        );

        $result = $action->execute($competencia->uuid, [
            'data_emissao' => '2026-05-10',
            'valor' => 450.10,
            'documento' => 'NF-450',
            'serie' => '1',
        ]);

        $this->assertSame($previsao->uuid, $result['data']['previsao_uuid']);
        $this->assertSame($competencia->uuid, $result['data']['competencia_uuid']);
        $this->assertSame('E', $result['data']['status_competencia']);
        $this->assertSame('2026-05-10', $result['data']['data_emissao']);
        $this->assertSame('2026-05-31', $result['data']['data_vencimento']);
        $this->assertSame(450.10, $result['data']['valor']);
    }

    public function test_execute_throws_when_competencia_is_already_effectivated(): void
    {
        $previsao = new PrevisaoDespesa();
        $previsao->forceFill([
            'uuid' => 'f3035fd7-4333-498c-9f57-6707e45e89d9',
        ]);
        $previsao->exists = true;

        $competencia = new PrevisaoDespesaCompetencia();
        $competencia->forceFill([
            'uuid' => '8b54bd66-3eee-44fa-ae74-805e927eba1d',
            'previsao_despesa_uuid' => $previsao->uuid,
            'status' => PrevisaoDespesaCompetenciaStatus::EFETIVADA,
        ]);
        $competencia->setRelation('previsao', $previsao);
        $competencia->exists = true;

        $previsaoRepo = Mockery::mock(PrevisaoDespesaRepository::class);
        $previsaoRepo->shouldReceive('findCompetenciaByUuidForUpdateOrFail')
            ->once()
            ->with($competencia->uuid, ['previsao'])
            ->andReturn($competencia);
        $previsaoRepo->shouldReceive('findByUuidForUpdateOrFail')
            ->once()
            ->with($previsao->uuid)
            ->andReturn($previsao);

        $faturaRepo = Mockery::mock(FinanceiroFaturaRepository::class);
        $contabilizacaoService = Mockery::mock(ContabilizacaoPorHistoricoService::class);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new EfetivarPrevisaoDespesaCompetenciaAction(
            $previsaoRepo,
            $faturaRepo,
            $contabilizacaoService
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Competência já efetivada.');

        $action->execute($competencia->uuid, [
            'data_emissao' => '2026-05-10',
            'valor' => 100,
            'documento' => 'NF-100',
            'serie' => '1',
        ]);
    }
}
