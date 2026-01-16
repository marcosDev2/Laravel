<?php

namespace Tests\Unit\Action\Controladoria\PlanoDeContas;

use Tests\TestCase;
use App\Actions\Controladoria\PlanoDeContas\DeletePlanoDeContasAction;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use Illuminate\Support\Facades\DB;
use App\Repositories\Controladoria\HistoricoRepository;
use DomainException;

class DeletePlanoDeContasActionTest extends TestCase
{
    public function test_it_deletes_related_records_when_ids_present()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);

        $planoId = 42;

        $repoEmpresa->expects($this->once())
            ->method('getIdsByPlanoDeContasId')
            ->with($planoId)
            ->willReturn([10, 20]);

        $repoSaldo->expects($this->once())
            ->method('deleteByEmpresaPlanoDeContasIds')
            ->with([10, 20]);

        $repoEmpresa->expects($this->once())
            ->method('deleteByPlanoDeContasId')
            ->with($planoId);

        $repo->expects($this->once())
            ->method('deleteById')
            ->with($planoId);

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo);

        $action->execute($planoId);
    }

    public function test_it_skips_saldo_delete_when_no_ids()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);

        $planoId = 99;

        $repoEmpresa->expects($this->once())
            ->method('getIdsByPlanoDeContasId')
            ->with($planoId)
            ->willReturn([]);

        $repoSaldo->expects($this->never())
            ->method('deleteByEmpresaPlanoDeContasIds');

        $repoEmpresa->expects($this->once())
            ->method('deleteByPlanoDeContasId')
            ->with($planoId);

        $repo->expects($this->once())
            ->method('deleteById')
            ->with($planoId);

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo);

        $action->execute($planoId);
    }

    public function test_it_runs_all_deletions_inside_a_database_transaction()
    {
        // ensure transaction wrapper is used
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);

        $planoId = 55;

        $repoEmpresa->method('getIdsByPlanoDeContasId')->with($planoId)->willReturn([5]);

        $repoSaldo->expects($this->once())->method('deleteByEmpresaPlanoDeContasIds')->with([5]);
        $repoEmpresa->expects($this->once())->method('deleteByPlanoDeContasId')->with($planoId);
        $repo->expects($this->once())->method('deleteById')->with($planoId);

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo);
        $action->execute($planoId);
    }

    public function test_it_rolls_back_all_deletions_when_any_step_fails()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);

        $planoId = 77;

        $repoEmpresa->expects($this->once())
            ->method('getIdsByPlanoDeContasId')
            ->with($planoId)
            ->willReturn([101]);

        // simulate failure when deleting saldos
        $repoSaldo->expects($this->once())
            ->method('deleteByEmpresaPlanoDeContasIds')
            ->with([101])
            ->willThrowException(new \Exception('db error'));

        // subsequent deletions must NOT be called due to exception
        $repoEmpresa->expects($this->never())->method('deleteByPlanoDeContasId');
        $repo->expects($this->never())->method('deleteById');

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('db error');

        $action->execute($planoId);
    }

    public function test_it_handles_non_existing_plano_de_contas_gracefully()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);

        $planoId = 123456;

        // no vinculos and deleteById should simply run (repository uses query()->delete())
        $repoEmpresa->expects($this->once())->method('getIdsByPlanoDeContasId')->with($planoId)->willReturn([]);
        $repoSaldo->expects($this->never())->method('deleteByEmpresaPlanoDeContasIds');
        $repoEmpresa->expects($this->once())->method('deleteByPlanoDeContasId')->with($planoId);
        $repo->expects($this->once())->method('deleteById')->with($planoId);

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo);
        $action->execute($planoId);
    }

    public function test_it_prevents_deleting_plano_when_historico_exists()
    {
        DB::shouldReceive('transaction')->never();

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);

        $planoId = 321;

        // bind a mock HistoricoRepository into the container that reports existence
        $histRepo = $this->createMock(HistoricoRepository::class);
        $histRepo->expects($this->once())
            ->method('existsByContaId')
            ->with($planoId)
            ->willReturn(true);

        $this->app->instance(HistoricoRepository::class, $histRepo);

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Não é possível apagar plano vinculado a um histórico.');

        $action->execute($planoId);
    }
}
