<?php

namespace Tests\Unit\Actions\Controladoria\Historico;

use App\Actions\Controladoria\Historico\CreateHistoricoAction;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use DomainException;
use PHPUnit\Framework\TestCase;
use App\Models\Pessoa\Empresa as EmpresaModel;
use App\Models\Controladoria\Historico as HistoricoModel;
use App\Models\Controladoria\PlanoDeContas as PlanoDeContasModel;

/**
 * Normalização de UUID da empresa
 *
 * Esses testes cobrem os casos de entrada para a chave de empresa:
 * - aceita `uuid_empresa` (string | array)
 * - aceita chave legada `empresa_uuid` (string | array)
 * - quando ambas existem, prioriza `uuid_empresa`
 * - quando nenhuma existe cria um único histórico com `empresa_id = null`
 *
 */
class CreateHistoricoActionTest extends TestCase
{
    private function makeAction($repoExpectations = [], $empresaExpectations = [], $planoExpectations = [])
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);

        // Apply expectations/callbacks if provided
        foreach ($repoExpectations as $method => $setup) {
            $expects = $setup['times'] ?? $this->any();
            $repo->expects($expects)->method($method)
                ->willReturnCallback($setup['callback'] ?? function () use ($setup) { return $setup['return'] ?? null; });
        }

        foreach ($empresaExpectations as $method => $setup) {
            $expects = $setup['times'] ?? $this->any();
            $empresaRepo->expects($expects)->method($method)
                ->willReturnCallback($setup['callback'] ?? function () use ($setup) { return $setup['return'] ?? null; });
        }

        foreach ($planoExpectations as $method => $setup) {
            $expects = $setup['times'] ?? $this->any();
            $planoRepo->expects($expects)->method($method)
                ->willReturnCallback($setup['callback'] ?? function () use ($setup) { return $setup['return'] ?? null; });
        }

        return new CreateHistoricoAction($repo, $empresaRepo, $planoRepo);
    }

    public function test_execute_accepts_uuid_empresa_as_string_and_creates_for_that_empresa()
    {
        $empresa = new EmpresaModel();
        $empresa->id = 10;

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->with('e-uuid')->willReturn($empresa);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('existsDuplicate')->with(10, 'desc', null, null)->willReturn(false);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return $payload['empresa_id'] === 10 && isset($payload['uuid']) && $payload['descricao'] === 'desc';
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 1; return $m; });

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);

        $action = new CreateHistoricoAction($repo, $empresaRepo, $planoRepo);
        $result = $action->execute(['uuid_empresa' => 'e-uuid', 'descricao' => 'desc']);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
    }

    public function test_execute_accepts_empresa_uuid_legacy_key_as_string_and_creates_for_that_empresa()
    {
        $empresa = new EmpresaModel();
        $empresa->id = 11;

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->with('legacy-uuid')->willReturn($empresa);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('existsDuplicate')->with(11, 'd', null, null)->willReturn(false);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            // assert important payload keys
            return isset($payload['empresa_id']) && $payload['empresa_id'] === 11
                && isset($payload['uuid']) && is_string($payload['uuid']) && strlen($payload['uuid']) > 0
                && array_key_exists('descricao', $payload) && $payload['descricao'] === 'd'
                && array_key_exists('ativo', $payload);
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 2; return $m; });

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);

        $action = new CreateHistoricoAction($repo, $empresaRepo, $planoRepo);
        $result = $action->execute(['empresa_uuid' => 'legacy-uuid', 'descricao' => 'd']);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
    }

    public function test_execute_accepts_uuid_empresa_as_array_and_creates_one_per_empresa()
    {
        $uuids = ['a', 'b'];
        $empA = new EmpresaModel(); $empA->id = 1;
        $empB = new EmpresaModel(); $empB->id = 2;

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->exactly(2))->method('findByUuid')->willReturnOnConsecutiveCalls($empA, $empB);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->exactly(2))->method('existsDuplicate')->willReturn(false);
        $repo->expects($this->exactly(2))->method('create')->willReturnOnConsecutiveCalls((function () { $m = new HistoricoModel(); $m->id = 3; return $m; })(), (function () { $m = new HistoricoModel(); $m->id = 4; return $m; })());

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);

        $action = new CreateHistoricoAction($repo, $empresaRepo, $planoRepo);
        $result = $action->execute(['uuid_empresa' => $uuids, 'descricao' => 'x']);

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
    }

    public function test_execute_accepts_empresa_uuid_legacy_key_as_array_and_creates_one_per_empresa()
    {
        $uuids = ['c', 'd'];
        $empC = new EmpresaModel(); $empC->id = 5;
        $empD = new EmpresaModel(); $empD->id = 6;

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->exactly(2))->method('findByUuid')->willReturnOnConsecutiveCalls($empC, $empD);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->exactly(2))->method('existsDuplicate')->willReturn(false);
        $repo->expects($this->exactly(2))->method('create')->willReturnOnConsecutiveCalls((function () { $m = new HistoricoModel(); $m->id = 7; return $m; })(), (function () { $m = new HistoricoModel(); $m->id = 8; return $m; })());

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);

        $action = new CreateHistoricoAction($repo, $empresaRepo, $planoRepo);
        $result = $action->execute(['empresa_uuid' => $uuids, 'descricao' => 'y']);

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
    }

    public function test_execute_when_both_uuid_keys_are_provided_prefers_uuid_empresa()
    {
        $emp = new EmpresaModel(); $emp->id = 20;

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->with('prefered')->willReturn($emp);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('existsDuplicate')->with(20, null, null, null)->willReturn(false);
        $repo->expects($this->once())->method('create')->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 9; return $m; });

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);

        $action = new CreateHistoricoAction($repo, $empresaRepo, $planoRepo);
        $result = $action->execute(['uuid_empresa' => 'prefered', 'empresa_uuid' => 'other']);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
    }

    public function test_execute_without_empresa_uuid_creates_single_historico_with_empresa_id_null()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return array_key_exists('empresa_id', $payload) && $payload['empresa_id'] === null;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 12; return $m; });

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);

        $action = new CreateHistoricoAction($repo, $empresaRepo, $planoRepo);
        $result = $action->execute(['descricao' => 'no-company']);

        $this->assertIsObject($result);
    }

    public function test_execute_without_empresa_uuid_sets_uuid_and_calls_repo_create_with_expected_payload()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $createdPayloads = [];
        $repo->expects($this->once())->method('create')->willReturnCallback(function ($payload) use (&$createdPayloads) {
            $createdPayloads[] = $payload;
            $m = new HistoricoModel(); $m->id = 13; return $m;
        });

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);

        $action = new CreateHistoricoAction($repo, $empresaRepo, $planoRepo);
        $action->execute([]);

        // assert payload details
        $this->assertCount(1, $createdPayloads);
        $payload = $createdPayloads[0];
        $this->assertArrayHasKey('uuid', $payload);
        $this->assertNotEmpty($payload['uuid']);
        $this->assertArrayHasKey('empresa_id', $payload);
        $this->assertNull($payload['empresa_id']);
    }

    public function test_execute_without_empresa_uuid_defaults_ativo_to_true()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return $payload['ativo'] === true;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 14; return $m; });

        $action = new CreateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute([]);
    }

    public function test_execute_without_empresa_uuid_uses_provided_ativo_value()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return $payload['ativo'] === false;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 15; return $m; });

        $action = new CreateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute(['ativo' => false]);
    }

    public function test_execute_without_empresa_uuid_sets_descricao_created_by_null_when_not_provided()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return array_key_exists('descricao', $payload) && $payload['descricao'] === null && array_key_exists('created_by', $payload) && $payload['created_by'] === null;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 16; return $m; });

        $action = new CreateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute([]);
    }

    public function test_execute_with_conta_debito_indice_resolves_plano_and_sets_conta_debito_id()
    {
        $plano = new PlanoDeContasModel(); $plano->id = 99;
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->once())->method('findByIndice')->with('1.1')->willReturn($plano);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return $payload['conta_debito_id'] === 99;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 17; return $m; });

        $action = new CreateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $planoRepo);
        $action->execute(['conta_debito_indice' => '1.1']);
    }

    public function test_execute_with_invalid_conta_debito_indice_throws_domain_exception()
    {
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->once())->method('findByIndice')->with('bad')->willReturn(null);

        $this->expectException(DomainException::class);

        $action = new CreateHistoricoAction($this->createMock(HistoricoRepository::class), $this->createMock(EmpresaRepository::class), $planoRepo);
        $action->execute(['conta_debito_indice' => 'bad']);
    }

    public function test_execute_with_conta_credito_indice_resolves_plano_and_sets_conta_credito_id()
    {
        $plano = new PlanoDeContasModel(); $plano->id = 199;
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->once())->method('findByIndice')->with('2.2')->willReturn($plano);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return $payload['conta_credito_id'] === 199;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 18; return $m; });

        $action = new CreateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $planoRepo);
        $action->execute(['conta_credito_indice' => '2.2']);
    }

    public function test_execute_with_invalid_conta_credito_indice_throws_domain_exception()
    {
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->once())->method('findByIndice')->with('bad2')->willReturn(null);

        $this->expectException(DomainException::class);

        $action = new CreateHistoricoAction($this->createMock(HistoricoRepository::class), $this->createMock(EmpresaRepository::class), $planoRepo);
        $action->execute(['conta_credito_indice' => 'bad2']);
    }

    public function test_execute_without_conta_debito_indice_sets_conta_debito_id_null()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return $payload['conta_debito_id'] === null;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 19; return $m; });

        $action = new CreateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute([]);
    }

    public function test_execute_without_conta_credito_indice_sets_conta_credito_id_null()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return $payload['conta_credito_id'] === null;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 20; return $m; });

        $action = new CreateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $action->execute([]);
    }

    public function test_execute_with_empresa_uuid_array_creates_multiple_historicos_and_returns_array()
    {
        $uuids = ['p1', 'p2', 'p3'];
        $emps = [ (function () { $m = new EmpresaModel(); $m->id = 21; return $m; })(), (function () { $m = new EmpresaModel(); $m->id = 22; return $m; })(), (function () { $m = new EmpresaModel(); $m->id = 23; return $m; })() ];

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->exactly(3))->method('findByUuid')->willReturnOnConsecutiveCalls(...$emps);

        $createdPayloads = [];
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->exactly(3))->method('existsDuplicate')->willReturn(false);
        $repo->method('create')->willReturnCallback(function ($payload) use (&$createdPayloads) {
            $createdPayloads[] = $payload;
            $m = new HistoricoModel(); static $i = 31; $m->id = $i++; return $m;
        });

        $action = new CreateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $result = $action->execute(['uuid_empresa' => $uuids]);

        $this->assertIsArray($result);
        $this->assertCount(3, $result);

        // validate payloads correspond to returned empresas in order
        $this->assertCount(3, $createdPayloads);
        $this->assertEquals(21, $createdPayloads[0]['empresa_id']);
        $this->assertEquals(22, $createdPayloads[1]['empresa_id']);
        $this->assertEquals(23, $createdPayloads[2]['empresa_id']);
    }

    public function test_execute_when_empresa_not_found_throws_domain_exception()
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->willReturn(null);

        $this->expectException(DomainException::class);

        $action = new CreateHistoricoAction($this->createMock(HistoricoRepository::class), $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $action->execute(['uuid_empresa' => 'missing']);
    }

    public function test_execute_when_duplicate_exists_throws_domain_exception()
    {
        $emp = new EmpresaModel(); $emp->id = 40;
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->willReturn($emp);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('existsDuplicate')->with(40, null, null, null)->willReturn(true);

        $this->expectException(DomainException::class);

        $action = new CreateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $action->execute(['uuid_empresa' => ['only-one']]);
    }

    public function test_execute_checks_duplicate_with_expected_parameters_empresa_id_descricao_contas()
    {
        $emp = new EmpresaModel(); $emp->id = 50;
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->willReturn($emp);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('existsDuplicate')->with(50, 'descr', 5, 6)->willReturn(false);
        $repo->expects($this->once())->method('create')->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 99; return $m; });

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->exactly(2))->method('findByIndice')->willReturnOnConsecutiveCalls((function () { $m = new PlanoDeContasModel(); $m->id = 5; return $m; })(), (function () { $m = new PlanoDeContasModel(); $m->id = 6; return $m; })());

        $action = new CreateHistoricoAction($repo, $empresaRepo, $planoRepo);
        $action->execute(['uuid_empresa' => 'z', 'descricao' => 'descr', 'conta_debito_indice' => 'd', 'conta_credito_indice' => 'c']);
    }

    public function test_execute_calls_empresa_repo_find_by_uuid_for_each_uuid()
    {
        $uuids = ['x1', 'x2'];
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->exactly(2))->method('findByUuid')->willReturnOnConsecutiveCalls((function () { $m = new EmpresaModel(); $m->id = 1; return $m; })(), (function () { $m = new EmpresaModel(); $m->id = 2; return $m; })());

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->exactly(2))->method('existsDuplicate')->willReturn(false);
        $repo->expects($this->exactly(2))->method('create')->willReturnOnConsecutiveCalls((function () { $m = new HistoricoModel(); $m->id = 1; return $m; })(), (function () { $m = new HistoricoModel(); $m->id = 2; return $m; })());

        $action = new CreateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $action->execute(['uuid_empresa' => $uuids]);
    }

    public function test_execute_calls_repo_create_for_each_empresa_with_correct_empresa_id()
    {
        $uuids = ['m1', 'm2'];
        $emps = [ (function () { $m = new EmpresaModel(); $m->id = 7; return $m; })(), (function () { $m = new EmpresaModel(); $m->id = 8; return $m; })() ];

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->exactly(2))->method('findByUuid')->willReturnOnConsecutiveCalls(...$emps);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->exactly(2))->method('existsDuplicate')->willReturn(false);
        $repo->expects($this->exactly(2))->method('create')->willReturnOnConsecutiveCalls((function () { $m = new HistoricoModel(); $m->id = 1; return $m; })(), (function () { $m = new HistoricoModel(); $m->id = 2; return $m; })());

        $action = new CreateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $action->execute(['uuid_empresa' => $uuids]);
    }

    public function test_execute_generates_a_new_uuid_for_each_created_record()
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->willReturnCallback(function () { $m = new EmpresaModel(); $m->id = 66; return $m; });

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('existsDuplicate')->willReturn(false);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return isset($payload['uuid']) && is_string($payload['uuid']) && strlen($payload['uuid']) > 0;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 77; return $m; });

        $action = new CreateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $action->execute(['uuid_empresa' => 'one']);
    }

    public function test_execute_passes_descricao_created_by_ativo_in_payload_for_each_created_record()
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->willReturnCallback(function () { $m = new EmpresaModel(); $m->id = 88; return $m; });

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('existsDuplicate')->willReturn(false);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return $payload['descricao'] === 'hello' && $payload['created_by'] === 123 && $payload['ativo'] === false;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 100; return $m; });

        $action = new CreateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $action->execute(['uuid_empresa' => 'z', 'descricao' => 'hello', 'created_by' => 123, 'ativo' => false]);
    }

    public function test_execute_returns_created_models_in_same_order_as_input_uuids()
    {
        $uuids = ['u1', 'u2'];
        $emp1 = new EmpresaModel(); $emp1->id = 101;
        $emp2 = new EmpresaModel(); $emp2->id = 102;

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->exactly(2))->method('findByUuid')->willReturnOnConsecutiveCalls($emp1, $emp2);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->exactly(2))->method('existsDuplicate')->willReturn(false);
        $repo->expects($this->exactly(2))->method('create')->willReturnOnConsecutiveCalls((function () { $m = new HistoricoModel(); $m->tag = 'first'; return $m; })(), (function () { $m = new HistoricoModel(); $m->tag = 'second'; return $m; })());

        $action = new CreateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $result = $action->execute(['uuid_empresa' => $uuids]);

        $this->assertEquals('first', $result[0]->tag);
        $this->assertEquals('second', $result[1]->tag);
    }

    public function test_execute_with_empty_uuid_empresa_treated_as_no_company_and_creates_single_null_empresa()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            return array_key_exists('empresa_id', $payload) && $payload['empresa_id'] === null;
        }))->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 500; return $m; });

        $action = new CreateHistoricoAction($repo, $this->createMock(EmpresaRepository::class), $this->createMock(PlanoDeContaRepository::class));
        $result = $action->execute(['uuid_empresa' => '']);

        $this->assertIsObject($result);
    }

    public function test_execute_with_uuid_empresa_as_empty_array_creates_no_records_and_returns_empty_array()
    {
        // When an empty array is provided, the action should perform no creations
        // and return an empty array. Also, no empresa lookups should occur.

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->never())->method('create');

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->never())->method('findByUuid');

        $action = new CreateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $result = $action->execute(['uuid_empresa' => []]);

        $this->assertIsArray($result);
        $this->assertSame([], $result);
    }

    public function test_execute_with_descricao_null_allows_creation_and_checks_duplicate_with_null_descricao()
    {
        $emp = new EmpresaModel(); $emp->id = 700;
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->willReturn($emp);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('existsDuplicate')->with(700, null, null, null)->willReturn(false);
        $repo->expects($this->once())->method('create')->willReturnCallback(function () { $m = new HistoricoModel(); $m->id = 701; return $m; });

        $action = new CreateHistoricoAction($repo, $empresaRepo, $this->createMock(PlanoDeContaRepository::class));
        $result = $action->execute(['uuid_empresa' => ['z'], 'descricao' => null]);

        $this->assertIsArray($result);
    }
}
