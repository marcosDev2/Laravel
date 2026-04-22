<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\BaixaFinanceiroFaturaAction;
use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoBaixaFinanceiroFaturaService;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class BaixaFinanceiroFaturaActionTest extends TestCase
{
    public function test_execute_contabiliza_baixa_completa_sem_adiantamento_e_sem_ajustes(): void
    {
        $fatura = $this->makeFatura([
            'uuid' => 'fatura-1',
            'valor' => 100.0,
        ]);

        $repository = Mockery::mock(FinanceiroFaturaRepository::class);
        $repository->shouldReceive('findByUuidOrFail')
            ->once()
            ->with('fatura-1')
            ->andReturn($fatura);
        $repository->shouldReceive('update')
            ->once()
            ->andReturnUsing(function (FinanceiroFatura $model, array $attributes) {
                $model->forceFill($attributes);
                return $this->makeFreshableFatura($model->getAttributes());
            });

        $contabilizacao = Mockery::mock(ContabilizacaoBaixaFinanceiroFaturaService::class);
        $contabilizacao->shouldReceive('contabilizarBaixaDireta')
            ->once()
            ->with(
                Mockery::on(fn (FinanceiroFatura $faturaAtualizada): bool => (string) $faturaAtualizada->uuid === 'fatura-1'),
                100.0,
                '2026-04-22'
            );

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new BaixaFinanceiroFaturaAction($repository, $contabilizacao);

        $result = $action->execute('fatura-1', 100.0, '2026-04-22');

        $this->assertSame('completa', $result['tipo_baixa']);
        $this->assertSame('P', $result['fatura']->status->value);
        $this->assertSame(100.0, $result['fatura']->valor_baixa);
    }

    public function test_execute_contabiliza_apenas_valor_pago_na_baixa_parcial_sem_ajustes(): void
    {
        $fatura = $this->makeFatura([
            'uuid' => 'fatura-2',
            'valor' => 100.0,
        ]);

        $repository = Mockery::mock(FinanceiroFaturaRepository::class);
        $repository->shouldReceive('findByUuidOrFail')
            ->once()
            ->with('fatura-2')
            ->andReturn($fatura);
        $repository->shouldReceive('update')
            ->once()
            ->andReturnUsing(function (FinanceiroFatura $model, array $attributes) {
                $model->forceFill($attributes);
                return $model;
            });
        $repository->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function (array $payload): bool {
                return $payload['valor'] === 40.0
                    && $payload['status'] === FaturaStatus::ABERTA;
            }))
            ->andReturnUsing(function (array $attributes) {
                return $this->makeFreshableFatura($attributes);
            });

        $contabilizacao = Mockery::mock(ContabilizacaoBaixaFinanceiroFaturaService::class);
        $contabilizacao->shouldReceive('contabilizarBaixaDireta')
            ->once()
            ->with(Mockery::type(FinanceiroFatura::class), 60.0, '2026-04-22');

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new BaixaFinanceiroFaturaAction($repository, $contabilizacao);

        $result = $action->execute('fatura-2', 60.0, '2026-04-22');

        $this->assertSame('parcial', $result['tipo_baixa']);
        $this->assertSame(60.0, $result['fatura']->valor_baixa);
        $this->assertSame(40.0, $result['nova_fatura']->valor);
    }

    public function test_execute_nao_contabiliza_quando_baixa_tem_ajustes(): void
    {
        $fatura = $this->makeFatura([
            'uuid' => 'fatura-3',
            'valor' => 100.0,
        ]);

        $repository = Mockery::mock(FinanceiroFaturaRepository::class);
        $repository->shouldReceive('findByUuidOrFail')
            ->once()
            ->with('fatura-3')
            ->andReturn($fatura);
        $repository->shouldReceive('update')
            ->once()
            ->andReturnUsing(function (FinanceiroFatura $model, array $attributes) {
                $model->forceFill($attributes);
                return $this->makeFreshableFatura($model->getAttributes());
            });

        $contabilizacao = Mockery::mock(ContabilizacaoBaixaFinanceiroFaturaService::class);
        $contabilizacao->shouldNotReceive('contabilizarBaixaDireta');

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new BaixaFinanceiroFaturaAction($repository, $contabilizacao);

        $result = $action->execute('fatura-3', 110.0, '2026-04-22', 10.0);

        $this->assertSame('completa', $result['tipo_baixa']);
        $this->assertSame(110.0, $result['fatura']->valor_baixa);
    }

    private function makeFatura(array $overrides = []): FinanceiroFatura
    {
        return $this->makeFreshableFatura(array_merge([
            'uuid' => 'fatura-uuid',
            'empresa_uuid' => 'empresa-uuid',
            'uuid_pessoa' => 'empresa-pessoa-uuid',
            'pessoa_uuid' => 'pessoa-uuid',
            'historico_uuid' => 'historico-uuid',
            'categoria_financeira_uuid' => 'categoria-uuid',
            'centro_custo_uuid' => 'centro-uuid',
            'conta_fluxo_uuid' => 'fluxo-uuid',
            'tipo' => 0,
            'documento' => 'DOC-001',
            'serie' => 'A',
            'emissao' => '2026-04-01',
            'lancamento' => '2026-04-01',
            'vencimento' => '2026-04-20',
            'numero_parcela' => 1,
            'total_parcelas' => 1,
            'valor' => 100.0,
            'status' => FaturaStatus::ABERTA,
            'adiantamento' => false,
            'parcelamento_serial' => 123,
        ], $overrides));
    }

    private function makeFreshableFatura(array $attributes): FinanceiroFatura
    {
        $fatura = new class extends FinanceiroFatura
        {
            public function fresh($with = [])
            {
                return $this;
            }
        };

        $fatura->forceFill($attributes);
        $fatura->exists = true;

        return $fatura;
    }
}
