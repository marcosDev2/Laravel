<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\DeletePrevisaoDespesaAction;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesa;
use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class DeletePrevisaoDespesaActionTest extends TestCase
{
    public function test_execute_soft_deletes_previsao_when_no_competencia_effectivated(): void
    {
        $previsao = new PrevisaoDespesa();
        $previsao->forceFill([
            'uuid' => 'f3035fd7-4333-498c-9f57-6707e45e89d9',
        ]);
        $previsao->exists = true;

        $repository = Mockery::mock(PrevisaoDespesaRepository::class);
        $repository->shouldReceive('findByUuidForUpdateOrFail')
            ->once()
            ->with($previsao->uuid)
            ->andReturn($previsao);
        $repository->shouldReceive('hasCompetenciaEfetivada')
            ->once()
            ->with($previsao->uuid)
            ->andReturn(false);
        $repository->shouldReceive('delete')
            ->once()
            ->with($previsao);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new DeletePrevisaoDespesaAction($repository);
        $action->execute($previsao->uuid);

        $this->assertTrue(true);
    }

    public function test_execute_throws_when_any_competencia_is_effectivated(): void
    {
        $previsao = new PrevisaoDespesa();
        $previsao->forceFill([
            'uuid' => 'f3035fd7-4333-498c-9f57-6707e45e89d9',
        ]);
        $previsao->exists = true;

        $repository = Mockery::mock(PrevisaoDespesaRepository::class);
        $repository->shouldReceive('findByUuidForUpdateOrFail')
            ->once()
            ->with($previsao->uuid)
            ->andReturn($previsao);
        $repository->shouldReceive('hasCompetenciaEfetivada')
            ->once()
            ->with($previsao->uuid)
            ->andReturn(true);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $action = new DeletePrevisaoDespesaAction($repository);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Não é permitido excluir previsão com competência já efetivada.');

        $action->execute($previsao->uuid);
    }
}
