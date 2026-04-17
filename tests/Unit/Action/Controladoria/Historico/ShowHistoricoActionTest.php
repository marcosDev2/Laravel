<?php

namespace Tests\Unit\Actions\Controladoria\Historico;

use App\Actions\Controladoria\Historico\ShowHistoricoAction;
use App\Models\Controladoria\Historico as HistoricoModel;
use App\Models\Controladoria\PlanoDeContas as PlanoDeContasModel;
use App\Models\Crm\Empresa as EmpresaModel;
use App\Repositories\Controladoria\HistoricoRepository;
use DomainException;
use Illuminate\Database\Eloquent\Relations\Pivot;
use PHPUnit\Framework\TestCase;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class ShowHistoricoActionTest extends TestCase
{
    public function test_execute_returns_historico_data_when_found()
    {
        $h = new HistoricoModel();
        $h->uuid = 'h-1';
        $h->descricao = 'desc';
        $h->conta_debito_id = 5;
        $h->conta_credito_id = 6;
        $h->setRelation('contaDebito', null);
        $h->setRelation('contaCredito', null);
        $h->setRelation('empresas', new EloquentCollection([]));

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('h-1')->willReturn($h);

        $action = new ShowHistoricoAction($repo);
        $res = $action->execute('h-1');

        $this->assertArrayHasKey('data', $res);
        $this->assertIsArray($res['data']);
        $this->assertEquals('h-1', $res['data']['uuid']);
    }

    public function test_execute_throws_domain_exception_when_historico_not_found()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('miss')->willReturn(null);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Histórico não encontrado.');

        $action = new ShowHistoricoAction($repo);
        $action->execute('miss');
    }

    

    public function test_execute_sets_conta_debito_indice_from_relation_when_loaded()
    {
        $h = new HistoricoModel(); $h->uuid='u1';
        $p = new PlanoDeContasModel(); $p->indice = '1.2.3';
        $h->setRelation('contaDebito', $p);
        $h->setRelation('contaCredito', null);
        $h->setRelation('empresas', new EloquentCollection([]));

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u1');
        $this->assertArrayHasKey('conta_debito_indice', $res['data']);
        $this->assertEquals('1.2.3', $res['data']['conta_debito_indice']);
    }

    public function test_execute_sets_conta_credito_indice_from_relation_when_loaded()
    {
        $h = new HistoricoModel(); $h->uuid='u2';
        $p = new PlanoDeContasModel(); $p->indice = '9.9';
        $h->setRelation('contaCredito', $p);
        $h->setRelation('contaDebito', null);
        $h->setRelation('empresas', new EloquentCollection([]));

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u2');
        $this->assertArrayHasKey('conta_credito_indice', $res['data']);
        $this->assertEquals('9.9', $res['data']['conta_credito_indice']);
    }

    public function test_execute_sets_conta_debito_indice_null_when_relation_not_loaded()
    {
        $h = new HistoricoModel(); $h->uuid='u3';
        $h->setRelation('contaDebito', null);
        $h->setRelation('contaCredito', null);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u3');
        $this->assertArrayHasKey('conta_debito_indice', $res['data']);
        $this->assertNull($res['data']['conta_debito_indice']);
    }

    public function test_execute_sets_conta_credito_indice_null_when_relation_not_loaded()
    {
        $h = new HistoricoModel(); $h->uuid='u4';
        $h->setRelation('contaDebito', null);
        $h->setRelation('contaCredito', null);

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u4');
        $this->assertArrayHasKey('conta_credito_indice', $res['data']);
        $this->assertNull($res['data']['conta_credito_indice']);
    }

    public function test_execute_removes_conta_debito_id_from_response()
    {
        $h = new HistoricoModel(); $h->uuid='u5'; $h->conta_debito_id = 10; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $h->setRelation('empresas', new EloquentCollection([]));
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u5');
        $this->assertArrayNotHasKey('conta_debito_id', $res['data']);
    }

    public function test_execute_removes_conta_credito_id_from_response()
    {
        $h = new HistoricoModel(); $h->uuid='u6'; $h->conta_credito_id = 11; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $h->setRelation('empresas', new EloquentCollection([]));
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u6');
        $this->assertArrayNotHasKey('conta_credito_id', $res['data']);
    }

    public function test_execute_returns_array_with_data_key()
    {
        $h = new HistoricoModel(); $h->uuid='u7'; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $h->setRelation('empresas', new EloquentCollection([]));
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u7');
        $this->assertIsArray($res);
        $this->assertArrayHasKey('data', $res);
    }

    public function test_execute_returns_data_as_array()
    {
        $h = new HistoricoModel(); $h->uuid='u8'; $h->descricao='d'; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $h->setRelation('empresas', new EloquentCollection([]));
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u8');
        $this->assertIsArray($res['data']);
    }

    public function test_execute_preserves_original_historico_fields_in_data()
    {
        $h = new HistoricoModel(); $h->uuid='u9'; $h->descricao='keep'; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $h->setRelation('empresas', new EloquentCollection([]));
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u9');
        $this->assertEquals('keep', $res['data']['descricao']);
    }

    public function test_execute_does_not_mutate_original_historico_model()
    {
        $h = new HistoricoModel(); $h->uuid='u10'; $h->conta_debito_id = 7; $h->setRelation('contaDebito', null); $h->setRelation('contaCredito', null);
        $h->setRelation('empresas', new EloquentCollection([]));
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $copyBefore = $h->toArray();
        $res = (new ShowHistoricoAction($repo))->execute('u10');
        $after = $h->toArray();

        $this->assertEquals($copyBefore, $after, 'original model was mutated by the action');
    }

    public function test_execute_returns_only_normalized_fields_for_contas()
    {
        $h = new HistoricoModel(); $h->uuid='u11'; $h->conta_debito_id=1; $h->conta_credito_id=2;
        $pD = new PlanoDeContasModel(); $pD->indice='i-d';
        $pC = new PlanoDeContasModel(); $pC->indice='i-c';
        $h->setRelation('contaDebito', $pD);
        $h->setRelation('contaCredito', $pC);
        $h->setRelation('empresas', new EloquentCollection([]));

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($h);

        $res = (new ShowHistoricoAction($repo))->execute('u11');
        $this->assertArrayHasKey('conta_debito_indice', $res['data']);
        $this->assertArrayHasKey('conta_credito_indice', $res['data']);
        $this->assertArrayNotHasKey('conta_debito_id', $res['data']);
        $this->assertArrayNotHasKey('conta_credito_id', $res['data']);
    }

    public function test_execute_returns_uuid_pessoas_from_empresa_when_pivot_uuid_pessoa_is_missing(): void
    {
        $historico = new HistoricoModel(); $historico->uuid = 'u12';
        $historico->setRelation('contaDebito', null); $historico->setRelation('contaCredito', null);

        $empresa = new EmpresaModel(); $empresa->uuid = 'empresa-1'; $empresa->pessoa_uuid = 'pessoa-1';
        $empresa->setRelation('pivot', new Pivot(['ativo' => true]));
        $historico->setRelation('empresas', new EloquentCollection([$empresa]));

        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturn($historico);

        $res = (new ShowHistoricoAction($repo))->execute('u12');
        $this->assertSame(['pessoa-1'], $res['data']['uuid_pessoas']);
    }
}
