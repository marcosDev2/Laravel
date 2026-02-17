<?php

namespace Tests\Unit\Action\Controladoria\PlanoDeContas;

use Tests\TestCase;
use App\Actions\Controladoria\PlanoDeContas\DeletePlanoDeContasAction;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use App\Repositories\Controladoria\PlanoDeContasDadosBancariosRepository;
use Illuminate\Support\Facades\DB;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Models\Controladoria\PlanoDeContas;
use DomainException;

class DeletePlanoDeContasActionTest extends TestCase
{
    private function makePlano(string $indice = '1.1', int $id = 1, string $uuid = 'plano-test-uuid')
    {
        $plano = new PlanoDeContas();
        $plano->indice = $indice;
        $plano->id = $id;
        $plano->uuid = $uuid;

        return $plano;
    }

    public function test_it_deletes_related_records_when_ids_present()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        // prevent real HistoricoRepository DB access in tests: bind mock that reports no historicos
        $histRepo = $this->createMock(HistoricoRepository::class);
        $histRepo->method('existsByContaUuid')->willReturn(false);
        $this->app->instance(HistoricoRepository::class, $histRepo);

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoUuid = 'plano-uuid-42';
        $plano = $this->makePlano('2.1', 42, $planoUuid);

        $repo->expects($this->once())
            ->method('findByUuid')
            ->with($planoUuid)
            ->willReturn($plano);

        $repo->expects($this->once())
            ->method('hasSubContas')
            ->with('2.1')
            ->willReturn(false);

        $repoEmpresa->expects($this->once())
            ->method('getUuidsByPlanoDeContasUuid')
            ->with($planoUuid)
            ->willReturn(['empresa-plano-uuid-10', 'empresa-plano-uuid-20']);

        $repoSaldo->expects($this->once())
            ->method('deleteByEmpresaPlanoDeContasUuids')
            ->with(['empresa-plano-uuid-10', 'empresa-plano-uuid-20']);

        $repoEmpresa->expects($this->once())
            ->method('deleteByPlanoDeContasUuid')
            ->with($planoUuid);

        $dadosRepo->expects($this->once())
            ->method('deleteByPlanoUuid')
            ->with($planoUuid);

        $repo->expects($this->once())
            ->method('deleteByUuid')
            ->with($planoUuid);

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo, $dadosRepo);

        $action->execute($planoUuid);
    }

    public function test_it_skips_saldo_delete_when_no_ids()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        // prevent real HistoricoRepository DB access in tests
        $histRepo = $this->createMock(HistoricoRepository::class);
        $histRepo->method('existsByContaUuid')->willReturn(false);
        $this->app->instance(HistoricoRepository::class, $histRepo);

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoUuid = 'plano-uuid-99';
        $plano = $this->makePlano('3.1', 99, $planoUuid);

        $repo->expects($this->once())
            ->method('findByUuid')
            ->with($planoUuid)
            ->willReturn($plano);

        $repo->expects($this->once())
            ->method('hasSubContas')
            ->with('3.1')
            ->willReturn(false);

        $repoEmpresa->expects($this->once())
            ->method('getUuidsByPlanoDeContasUuid')
            ->with($planoUuid)
            ->willReturn([]);

        $repoSaldo->expects($this->never())
            ->method('deleteByEmpresaPlanoDeContasUuids');

        $repoEmpresa->expects($this->once())
            ->method('deleteByPlanoDeContasUuid')
            ->with($planoUuid);

        $dadosRepo->expects($this->once())
            ->method('deleteByPlanoUuid')
            ->with($planoUuid);

        $repo->expects($this->once())
            ->method('deleteByUuid')
            ->with($planoUuid);

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo, $dadosRepo);

        $action->execute($planoUuid);
    }

    public function test_it_runs_all_deletions_inside_a_database_transaction()
    {
        // ensure transaction wrapper is used
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        // prevent real HistoricoRepository DB access in tests
        $histRepo = $this->createMock(HistoricoRepository::class);
        $histRepo->method('existsByContaUuid')->willReturn(false);
        $this->app->instance(HistoricoRepository::class, $histRepo);

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoUuid = 'plano-uuid-55';
        $plano = $this->makePlano('4.1', 55, $planoUuid);

        $repo->expects($this->once())
            ->method('findByUuid')
            ->with($planoUuid)
            ->willReturn($plano);

        $repo->expects($this->once())
            ->method('hasSubContas')
            ->with('4.1')
            ->willReturn(false);

        $repoEmpresa->method('getUuidsByPlanoDeContasUuid')->with($planoUuid)->willReturn(['empresa-plano-uuid-5']);

        $repoSaldo->expects($this->once())->method('deleteByEmpresaPlanoDeContasUuids')->with(['empresa-plano-uuid-5']);
        $dadosRepo->expects($this->once())->method('deleteByPlanoUuid')->with($planoUuid);
        $repoEmpresa->expects($this->once())->method('deleteByPlanoDeContasUuid')->with($planoUuid);
        $repo->expects($this->once())->method('deleteByUuid')->with($planoUuid);

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo, $dadosRepo);
        $action->execute($planoUuid);
    }

    public function test_it_rolls_back_all_deletions_when_any_step_fails()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        // prevent real HistoricoRepository DB access in tests
        $histRepo = $this->createMock(HistoricoRepository::class);
        $histRepo->method('existsByContaUuid')->willReturn(false);
        $this->app->instance(HistoricoRepository::class, $histRepo);

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoUuid = 'plano-uuid-77';
        $plano = $this->makePlano('5.1', 77, $planoUuid);

        $repo->expects($this->once())
            ->method('findByUuid')
            ->with($planoUuid)
            ->willReturn($plano);

        $repo->expects($this->once())
            ->method('hasSubContas')
            ->with('5.1')
            ->willReturn(false);

        $repoEmpresa->expects($this->once())
            ->method('getUuidsByPlanoDeContasUuid')
            ->with($planoUuid)
            ->willReturn(['empresa-plano-uuid-101']);

        // simulate failure when deleting saldos
        $repoSaldo->expects($this->once())
            ->method('deleteByEmpresaPlanoDeContasUuids')
            ->with(['empresa-plano-uuid-101'])
            ->willThrowException(new \Exception('db error'));

        $dadosRepo->expects($this->never())->method('deleteByPlanoUuid');

        // subsequent deletions must NOT be called due to exception
        $repoEmpresa->expects($this->never())->method('deleteByPlanoDeContasUuid');
        $repo->expects($this->never())->method('deleteByUuid');

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo, $dadosRepo);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('db error');

        $action->execute($planoUuid);
    }

    public function test_it_handles_non_existing_plano_de_contas_gracefully()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        // prevent real HistoricoRepository DB access in tests
        $histRepo = $this->createMock(HistoricoRepository::class);
        $histRepo->method('existsByContaUuid')->willReturn(false);
        $this->app->instance(HistoricoRepository::class, $histRepo);

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoUuid = 'plano-uuid-123456';

        $repo->expects($this->once())
            ->method('findByUuid')
            ->with($planoUuid)
            ->willReturn(null);

        $repo->expects($this->never())
            ->method('hasSubContas');

        // no vinculos and deleteByUuid should simply run (repository uses query()->delete())
        $repoEmpresa->expects($this->once())->method('getUuidsByPlanoDeContasUuid')->with($planoUuid)->willReturn([]);
        $repoSaldo->expects($this->never())->method('deleteByEmpresaPlanoDeContasUuids');
        $dadosRepo->expects($this->once())->method('deleteByPlanoUuid')->with($planoUuid);
        $repoEmpresa->expects($this->once())->method('deleteByPlanoDeContasUuid')->with($planoUuid);
        $repo->expects($this->once())->method('deleteByUuid')->with($planoUuid);

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo, $dadosRepo);
        $action->execute($planoUuid);
    }

    public function test_it_prevents_deleting_plano_with_subcontas()
    {
        DB::shouldReceive('transaction')->never();

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoUuid = 'plano-uuid-888';
        $plano = $this->makePlano('8.8', 888, $planoUuid);

        $repo->expects($this->once())
            ->method('findByUuid')
            ->with($planoUuid)
            ->willReturn($plano);

        $repo->expects($this->once())
            ->method('hasSubContas')
            ->with('8.8')
            ->willReturn(true);

        $repoEmpresa->expects($this->never())->method('getUuidsByPlanoDeContasUuid');
        $repoSaldo->expects($this->never())->method('deleteByEmpresaPlanoDeContasUuids');
        $dadosRepo->expects($this->never())->method('deleteByPlanoUuid');

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo, $dadosRepo);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Não é possível apagar plano que possui subcontas.');

        $action->execute($planoUuid);
    }

    public function test_it_prevents_deleting_plano_when_historico_exists()
    {
        DB::shouldReceive('transaction')->never();

        $repo = $this->createMock(PlanoDeContaRepository::class);
        $repoEmpresa = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $repoSaldo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoUuid = 'plano-uuid-321';
        $plano = $this->makePlano('6.1', 321, $planoUuid);

        $repo->expects($this->once())
            ->method('findByUuid')
            ->with($planoUuid)
            ->willReturn($plano);

        $repo->expects($this->once())
            ->method('hasSubContas')
            ->with('6.1')
            ->willReturn(false);

        // bind a mock HistoricoRepository into the container that reports existence
        $histRepo = $this->createMock(HistoricoRepository::class);
        $histRepo->expects($this->once())
            ->method('existsByContaUuid')
            ->with('plano-uuid-321')
            ->willReturn(true);

        $this->app->instance(HistoricoRepository::class, $histRepo);

        $dadosRepo->expects($this->never())->method('deleteByPlanoUuid');

        $action = new DeletePlanoDeContasAction($repo, $repoEmpresa, $repoSaldo, $dadosRepo);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Não é possível apagar plano vinculado a um histórico.');

        $action->execute($planoUuid);
    }
}
