<?php

namespace Tests\Unit\Actions\Controladoria\Historico;

use App\Actions\Controladoria\Historico\UpdateHistoricoAction;
use App\Models\Controladoria\Historico as HistoricoModel;
use App\Models\Pessoa\Empresa as EmpresaModel;
use App\Models\Controladoria\PlanoDeContas as PlanoDeContasModel;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use DomainException;
use PHPUnit\Framework\TestCase;

class UpdateHistoricoActionTest extends TestCase
{
    public function test_execute_throws_domain_exception_when_historico_not_found()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('not-found')->willReturn(null);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Histórico não encontrado.');

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('not-found', []);
    }

    public function test_execute_calls_repo_find_by_uuid_with_given_uuid()
    {
        $h = new HistoricoModel(); $h->uuid = 'u'; $h->empresa_id = 1; $h->conta_debito_id = 2; $h->conta_credito_id = 3;
        $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('u')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturn($h);

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $res = $action->execute('u', []);

        $this->assertEquals($h, $res);
    }

    public function test_execute_keeps_existing_empresa_id_when_empresa_uuid_not_provided()
    {
        $h = new HistoricoModel(); $h->uuid='e1'; $h->empresa_id = 77; $h->conta_debito_id = 0; $h->conta_credito_id = 0;
        $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });
        $repo->expects($this->once())->method('syncEmpresasAtivo')->with($this->isInstanceOf(HistoricoModel::class), []);

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('e1', []);

        $this->assertArrayNotHasKey('empresa_id', $captured);
    }

    public function test_execute_sets_empresa_id_when_empresa_uuid_is_provided_and_found()
    {
        $h = new HistoricoModel(); $h->uuid='e2'; $h->empresa_id = 1; $h->conta_debito_id = 0; $h->conta_credito_id = 0;
        $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $empresa = new EmpresaModel(); $empresa->id = 10;
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->with('new-uuid')->willReturn($empresa);

        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });
        $repo->expects($this->once())->method('syncEmpresasAtivo')->with($this->isInstanceOf(HistoricoModel::class), [10]);

        $action = new UpdateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $action->execute('e2', ['empresa_uuid' => 'new-uuid']);

        $this->assertArrayNotHasKey('empresa_id', $captured);
    }

    public function test_execute_sets_empresa_id_null_when_empresa_uuid_is_provided_as_null_or_empty()
    {
        $h = new HistoricoModel(); $h->uuid='e3'; $h->empresa_id = 5; $h->conta_debito_id = 0; $h->conta_credito_id = 0;
        $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $captured = null;
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });
        $repo->expects($this->once())->method('syncEmpresasAtivo')->with($this->isInstanceOf(HistoricoModel::class), []);

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('e3', ['empresa_uuid' => '']);

        $this->assertArrayNotHasKey('empresa_id', $captured);
    }

    public function test_execute_throws_domain_exception_when_empresa_uuid_not_found()
    {
        $h = new HistoricoModel(); $h->uuid='e4'; $h->empresa_id = 1; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->with('bad')->willReturn(null);

        $this->expectException(DomainException::class);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $action = new UpdateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $action->execute('e4', ['empresa_uuid' => 'bad']);
    }

    public function test_execute_keeps_existing_conta_debito_id_when_conta_debito_indice_not_provided()
    {
        $h = new HistoricoModel(); $h->uuid='c1'; $h->conta_debito_id = 33; $h->conta_credito_id = 0; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('c1', []);

        $this->assertEquals(33, $captured['conta_debito_id']);
    }

    public function test_execute_sets_conta_debito_id_when_conta_debito_indice_is_provided_and_found()
    {
        $h = new HistoricoModel(); $h->uuid='c2'; $h->conta_debito_id = 0; $h->conta_credito_id = 0; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $plano = new PlanoDeContasModel(); $plano->id = 55;
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->once())->method('findByIndice')->with('1.1')->willReturn($plano);

        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $planoRepo);
        $action->execute('c2', ['conta_debito_indice' => '1.1']);

        $this->assertEquals(55, $captured['conta_debito_id']);
    }

    public function test_execute_sets_conta_debito_id_null_when_conta_debito_indice_is_provided_as_null_or_empty()
    {
        $h = new HistoricoModel(); $h->uuid='c3'; $h->conta_debito_id = 44; $h->conta_credito_id = 0; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('c3', ['conta_debito_indice' => '']);

        $this->assertArrayHasKey('conta_debito_id', $captured);
        $this->assertNull($captured['conta_debito_id']);
    }

    public function test_execute_throws_domain_exception_when_conta_debito_indice_not_found()
    {
        $h = new HistoricoModel(); $h->uuid='c4'; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->once())->method('findByIndice')->with('bad')->willReturn(null);

        $this->expectException(DomainException::class);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $planoRepo);
        $action->execute('c4', ['conta_debito_indice' => 'bad']);
    }

    public function test_execute_keeps_existing_conta_credito_id_when_conta_credito_indice_not_provided()
    {
        $h = new HistoricoModel(); $h->uuid='cc1'; $h->conta_credito_id = 77; $h->conta_debito_id = 0; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('cc1', []);

        $this->assertEquals(77, $captured['conta_credito_id']);
    }

    public function test_execute_sets_conta_credito_id_when_conta_credito_indice_is_provided_and_found()
    {
        $h = new HistoricoModel(); $h->uuid='cc2'; $h->conta_credito_id = 0; $h->conta_debito_id = 0; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $plano = new PlanoDeContasModel(); $plano->id = 88;
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->once())->method('findByIndice')->with('2.2')->willReturn($plano);

        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $planoRepo);
        $action->execute('cc2', ['conta_credito_indice' => '2.2']);

        $this->assertEquals(88, $captured['conta_credito_id']);
    }

    public function test_execute_sets_conta_credito_id_null_when_conta_credito_indice_is_provided_as_null_or_empty()
    {
        $h = new HistoricoModel(); $h->uuid='cc3'; $h->conta_credito_id = 99; $h->conta_debito_id = 0; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('cc3', ['conta_credito_indice' => '']);

        $this->assertArrayHasKey('conta_credito_id', $captured);
        $this->assertNull($captured['conta_credito_id']);
    }

    public function test_execute_throws_domain_exception_when_conta_credito_indice_not_found()
    {
        $h = new HistoricoModel(); $h->uuid='cc4'; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->once())->method('findByIndice')->with('bad2')->willReturn(null);

        $this->expectException(DomainException::class);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $planoRepo);
        $action->execute('cc4', ['conta_credito_indice' => 'bad2']);
    }

    public function test_execute_includes_descricao_in_payload_only_when_provided()
    {
        $h = new HistoricoModel(); $h->uuid='p1'; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('p1', ['descricao' => 'new']);

        $this->assertArrayHasKey('descricao', $captured);
        $this->assertEquals('new', $captured['descricao']);
    }

    public function test_execute_includes_created_by_in_payload_only_when_provided()
    {
        $h = new HistoricoModel(); $h->uuid='p2'; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('p2', ['created_by' => 555]);

        $this->assertArrayHasKey('created_by', $captured);
        $this->assertEquals(555, $captured['created_by']);
    }

    public function test_execute_casts_ativo_to_boolean_when_provided()
    {
        $h = new HistoricoModel(); $h->uuid='p3'; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('p3', ['ativo' => 0]);

        $this->assertArrayHasKey('ativo', $captured);
        $this->assertFalse($captured['ativo']);
    }

    public function test_execute_does_not_include_optional_fields_when_not_provided()
    {
        $h = new HistoricoModel(); $h->uuid='p4'; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $captured = null;
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->willReturnCallback(function ($uuid, $payload) use (&$captured, $h) { $captured = $payload; return $h; });

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute('p4', []);

        $this->assertArrayNotHasKey('descricao', $captured);
        $this->assertArrayNotHasKey('created_by', $captured);
        $this->assertArrayNotHasKey('ativo', $captured);
    }

    public function test_execute_calls_repo_update_by_uuid_with_expected_payload_and_returns_result()
    {
        $h = new HistoricoModel(); $h->uuid='r1'; $h->empresa_id = 2; $h->conta_debito_id = 3; $h->conta_credito_id = 4; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);

        $expectedPayload = ['conta_debito_id' => 3, 'conta_credito_id' => 4, 'descricao' => 'd'];

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->willReturn($h);
        $repo->expects($this->once())->method('updateByUuid')->with('r1', $this->callback(function ($payload) use ($expectedPayload) {
            // allow payload to include only expected keys (may include optional keys if present)
            foreach ($expectedPayload as $k => $v) {
                if (!array_key_exists($k, $payload) || $payload[$k] !== $v) return false;
            }
            return true;
        }))->willReturn($h);

        $action = new UpdateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $res = $action->execute('r1', ['descricao' => 'd']);

        $this->assertEquals($h, $res);
    }
}
