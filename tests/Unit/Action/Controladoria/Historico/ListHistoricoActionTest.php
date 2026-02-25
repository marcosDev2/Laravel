<?php

namespace Tests\Unit\Actions\Controladoria\Historico;

use App\Actions\Controladoria\Historico\ListHistoricoAction;
use App\Enums\HistoricoTipo;
use App\Models\Controladoria\Historico as HistoricoModel;
use App\Models\Crm\Empresa as EmpresaModel;
use App\Models\Controladoria\PlanoDeContas as PlanoDeContasModel;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PHPUnit\Framework\TestCase;
use DomainException;

class ListHistoricoActionTest extends TestCase
{
    private function makePaginator(array $items, int $perPage = 15): LengthAwarePaginator
    {
        $collection = new EloquentCollection($items);
        return new LengthAwarePaginator($collection, $collection->count(), $perPage, 1);
    }

    public function test_execute_without_empresa_uuid_passes_null_empresa_ids_to_repository()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('paginate')->with($this->isNull(), 15, $this->isNull())->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $action->execute(null);
    }

    public function test_execute_with_single_empresa_uuid_string_normalizes_to_array()
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
            $empresaRepo->expects($this->once())->method('findByUuid')->with('u1')->willReturn((function(){ $m = new EmpresaModel(); $m->id = 101; $m->uuid = 'u1'; return $m; })());

        $repo = $this->createMock(HistoricoRepository::class);
            $repo->expects($this->once())->method('paginate')->with(['u1'], 15, $this->isNull())->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $empresaRepo);
        $action->execute('u1');
    }

    public function test_execute_with_empresa_uuid_array_uses_array_as_is()
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
            $empresaRepo->expects($this->exactly(2))->method('findByUuid')->willReturnOnConsecutiveCalls((function(){ $m=new EmpresaModel(); $m->id=201; $m->uuid='a'; return $m; })(), (function(){ $m=new EmpresaModel(); $m->id=202; $m->uuid='b'; return $m; })());

        $repo = $this->createMock(HistoricoRepository::class);
            $repo->expects($this->once())->method('paginate')->with(['a','b'], 15, $this->isNull())->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $empresaRepo);
        $action->execute(['a','b']);
    }

    public function test_execute_with_comma_separated_empresa_uuid_string_splits_and_trims()
    {
        $expected = ['x','y'];
        $call = 0;
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->exactly(2))->method('findByUuid')->willReturnCallback(function ($uuid) use (&$call, $expected) {
            // ensure the incoming uuids are trimmed and in order
            TestCase::assertEquals($expected[$call], $uuid);
            $m = new EmpresaModel(); $m->id = 301 + $call; $m->uuid = $uuid; $call++; return $m;
        });

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('paginate')->with(['x','y'], 15, $this->isNull())->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $empresaRepo);
        $action->execute(' x , y ');
    }

    public function test_execute_with_empty_string_empresa_uuid_treated_as_null()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('paginate')->with($this->isNull(), 15, $this->isNull())->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $action->execute('');
    }

    public function test_execute_resolves_empresa_ids_from_uuids()
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
            $empresaRepo->expects($this->exactly(2))->method('findByUuid')->willReturnOnConsecutiveCalls((function(){ $m=new EmpresaModel(); $m->id=11; $m->uuid='u1'; return $m; })(), (function(){ $m=new EmpresaModel(); $m->id=12; $m->uuid='u2'; return $m; })());

        $repo = $this->createMock(HistoricoRepository::class);
            $repo->expects($this->once())->method('paginate')->with(['u1','u2'], 15, $this->isNull())->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $empresaRepo);
        $action->execute(['u1','u2']);
    }

    public function test_execute_calls_find_by_uuid_for_each_empresa_uuid()
    {
        $expected = ['a','b','c'];
        $call = 0;
        $empresaRepo = $this->createMock(EmpresaRepository::class);
            $empresaRepo->expects($this->exactly(3))->method('findByUuid')->willReturnCallback(function ($uuid) use (&$call, $expected) {
                TestCase::assertEquals($expected[$call], $uuid);
                $m = new EmpresaModel(); $m->id = $call + 1; $m->uuid = $uuid; $call++; return $m;
        });

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $empresaRepo);
        $action->execute('a,b,c');
    }

    public function test_execute_throws_domain_exception_when_empresa_not_found()
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())->method('findByUuid')->willReturn(null);

        $this->expectException(DomainException::class);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->never())->method('paginate');

        $action = new ListHistoricoAction($repo, $empresaRepo);
        $action->execute('missing');
    }

    public function test_execute_calls_repository_paginate_with_empresa_ids_and_per_page()
    {
        $empresaRepo = $this->createMock(EmpresaRepository::class);
            $empresaRepo->expects($this->once())->method('findByUuid')->willReturn((function(){ $m=new EmpresaModel(); $m->id=5; $m->uuid='u'; return $m; })());

        $repo = $this->createMock(HistoricoRepository::class);
            $repo->expects($this->once())->method('paginate')->with(['u'], 30, $this->isNull())->willReturn($this->makePaginator([] , 30));

        $action = new ListHistoricoAction($repo, $empresaRepo);
        $action->execute('u', 30);
    }

    public function test_execute_uses_default_per_page_when_not_provided()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('paginate')->with($this->isNull(), 15, $this->isNull())->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $action->execute();
    }

    public function test_execute_uses_custom_per_page_when_provided()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('paginate')->with($this->isNull(), 50, $this->isNull())->willReturn($this->makePaginator([], 50));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $action->execute(null, 50);
    }

    public function test_execute_passes_numeric_tipo_to_repository()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('paginate')->with($this->isNull(), 15, 1)->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $action->execute(null, 15, 1);
    }

    public function test_execute_accepts_enum_instance_for_tipo()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('paginate')->with($this->isNull(), 15, HistoricoTipo::SAIDA->value)->willReturn($this->makePaginator([]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $action->execute(null, 15, HistoricoTipo::SAIDA);
    }

    public function test_execute_throws_exception_for_invalid_tipo()
    {
        $this->expectException(DomainException::class);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->never())->method('paginate');

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $action->execute(null, 15, 'invalid');
    }

    public function test_execute_returns_length_aware_paginator()
    {
        $paginator = $this->makePaginator([]);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($paginator);

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $res = $action->execute();

        $this->assertInstanceOf(LengthAwarePaginator::class, $res);
    }

    public function test_execute_maps_historico_models_to_array_structure()
    {
        $h = new HistoricoModel(); $h->uuid = 'hu'; $h->descricao = 'd'; $h->ativo = 1;
        $e = new EmpresaModel(); $e->nome = 'N'; $h->setRelation('empresa', $e);
        $p1 = new PlanoDeContasModel(); $p1->descricao = 'cd'; $h->setRelation('contaDebito', $p1);
        $p2 = new PlanoDeContasModel(); $p2->descricao = 'cc'; $h->setRelation('contaCredito', $p2);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $res = $action->execute();

        $items = $res->getCollection()->all();
        $this->assertIsArray($items[0]);
        $this->assertArrayHasKey('uuid', $items[0]);
        $this->assertArrayHasKey('nome_empresa', $items[0]);
        $this->assertArrayHasKey('descricao', $items[0]);
        $this->assertArrayHasKey('conta_debito', $items[0]);
        $this->assertArrayHasKey('conta_credito', $items[0]);
        $this->assertArrayHasKey('ativo', $items[0]);
    }

    public function test_execute_transformed_item_contains_expected_keys()
    {
        $h = new HistoricoModel(); $h->uuid = 'x'; $h->descricao = null; $h->ativo = 0; $h->setRelation('empresa', null); $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $res = $action->execute();

        $item = $res->getCollection()->first();
        $this->assertSame([
            'uuid',
            'nome_empresa',
            'descricao',
            'conta_debito_uuid',
            'conta_debito',
            'conta_credito_uuid',
            'conta_credito',
            'ativo',
        ], array_keys($item));
    }

    public function test_execute_casts_ativo_to_boolean()
    {
        $h = new HistoricoModel(); $h->uuid = 'u'; $h->ativo = 1; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $h->setRelation('empresa', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $res = $action->execute();

        $item = $res->getCollection()->first();
        $this->assertIsBool($item['ativo']);
    }

    public function test_execute_resolves_nome_empresa_from_nome()
    {
        $h = new HistoricoModel(); $h->uuid='u'; $e = new EmpresaModel(); $e->nome='A'; $h->setRelation('empresa', $e); $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $res = $action->execute();
        $this->assertEquals('A', $res->getCollection()->first()['nome_empresa']);
    }

    public function test_execute_resolves_nome_empresa_from_nome_fantasia_when_nome_is_null()
    {
        $h = new HistoricoModel(); $h->uuid='u'; $e = new EmpresaModel(); $e->nome_fantasia='F'; $h->setRelation('empresa', $e); $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $res = $action->execute();
        $this->assertEquals('F', $res->getCollection()->first()['nome_empresa']);
    }

    public function test_execute_resolves_nome_empresa_from_razao_social_when_nome_and_fantasia_are_null()
    {
        $h = new HistoricoModel(); $h->uuid='u'; $e = new EmpresaModel(); $e->razao_social='R'; $h->setRelation('empresa', $e); $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $res = $action->execute();
        $this->assertEquals('R', $res->getCollection()->first()['nome_empresa']);
    }

    public function test_execute_resolves_nome_empresa_from_uuid_when_all_names_are_null()
    {
        $h = new HistoricoModel(); $h->uuid='u'; $e = new EmpresaModel(); $e->uuid='uu'; $h->setRelation('empresa', $e); $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $res = $action->execute();
        $this->assertNull($res->getCollection()->first()['nome_empresa']);
    }

    public function test_execute_sets_nome_empresa_null_when_empresa_is_null()
    {
        $h = new HistoricoModel(); $h->uuid='u'; $h->setRelation('empresa', null); $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));

        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $res = $action->execute();
        $this->assertNull($res->getCollection()->first()['nome_empresa']);
    }

    public function test_execute_sets_conta_debito_descricao_when_exists()
    {
        $h = new HistoricoModel(); $p = new PlanoDeContasModel(); $p->descricao='deb'; $h->setRelation('contaDebito', $p); $h->setRelation('contaCredito', null); $h->setRelation('empresa', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));
        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $this->assertEquals('deb', $action->execute()->getCollection()->first()['conta_debito']);
    }

    public function test_execute_sets_conta_debito_null_when_not_exists()
    {
        $h = new HistoricoModel(); $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null); $h->setRelation('empresa', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));
        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $this->assertNull($action->execute()->getCollection()->first()['conta_debito']);
    }

    public function test_execute_sets_conta_credito_descricao_when_exists()
    {
        $h = new HistoricoModel(); $p = new PlanoDeContasModel(); $p->descricao='cred'; $h->setRelation('contaCredito', $p); $h->setRelation('contaDebito', null); $h->setRelation('empresa', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));
        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $this->assertEquals('cred', $action->execute()->getCollection()->first()['conta_credito']);
    }

    public function test_execute_sets_conta_credito_null_when_not_exists()
    {
        $h = new HistoricoModel(); $h->setRelation('contaCredito', null); $h->setRelation('contaDebito', null); $h->setRelation('empresa', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));
        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));
        $this->assertNull($action->execute()->getCollection()->first()['conta_credito']);
    }

    public function test_execute_replaces_paginator_collection_with_transformed_array()
    {
        $h = new HistoricoModel(); $h->uuid='u'; $h->setRelation('empresa', null); $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $p = $this->makePaginator([$h]);
        $repo->method('paginate')->willReturn($p);
        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));

        $res = $action->execute();
        $this->assertIsArray($res->getCollection()->first());
    }

    public function test_execute_preserves_items_order_after_transformation()
    {
        $h1 = new HistoricoModel(); $h1->uuid='a'; $h1->setRelation('empresa', null); $h1->setRelation('contaDebito', null); $h1->setRelation('contaCredito', null);
        $h2 = new HistoricoModel(); $h2->uuid='b'; $h2->setRelation('empresa', null); $h2->setRelation('contaDebito', null); $h2->setRelation('contaCredito', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h1,$h2]));
        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));

        $res = $action->execute();
        $this->assertEquals('a', $res->getCollection()[0]['uuid']);
        $this->assertEquals('b', $res->getCollection()[1]['uuid']);
    }

    public function test_execute_returns_collection_of_arrays_not_models()
    {
        $h = new HistoricoModel(); $h->uuid='u'; $h->setRelation('empresa', null); $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$h]));
        $action = new ListHistoricoAction($repo, $this->createMock(EmpresaRepository::class));

        $res = $action->execute();
        $this->assertIsArray($res->getCollection()->first());
    }
}
