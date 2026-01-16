<?php

namespace Tests\Unit\Actions\Controladoria\Historico;

use App\Actions\Controladoria\Historico\DeleteHistoricoAction;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Models\Controladoria\Historico as HistoricoModel;
use DomainException;
use PHPUnit\Framework\TestCase;

class DeleteHistoricoActionTest extends TestCase
{
    public function test_execute_calls_find_by_uuid_with_given_uuid()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('h-uuid')->willReturn(new HistoricoModel());
        $repo->expects($this->once())->method('deleteByUuid')->with('h-uuid');

        $action = new DeleteHistoricoAction($repo);
        $action->execute('h-uuid');
    }

    public function test_execute_calls_delete_by_uuid_with_given_uuid()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('del-uuid')->willReturn(new HistoricoModel());
        $repo->expects($this->once())->method('deleteByUuid')->with('del-uuid');

        $action = new DeleteHistoricoAction($repo);
        $action->execute('del-uuid');
    }

    public function test_execute_deletes_historico_when_found()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->method('findByUuid')->willReturnCallback(function ($uuid) {
            $m = new HistoricoModel(); $m->uuid = $uuid; return $m;
        });
        $repo->expects($this->once())->method('deleteByUuid');

        $action = new DeleteHistoricoAction($repo);
        $action->execute('some-uuid');

        $this->addToAssertionCount(1);
    }

    public function test_execute_throws_domain_exception_when_historico_not_found()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('missing')->willReturn(null);
        $repo->expects($this->never())->method('deleteByUuid');

        $this->expectException(DomainException::class);

        $action = new DeleteHistoricoAction($repo);
        $action->execute('missing');
    }

    public function test_execute_does_not_call_delete_when_historico_not_found()
    {
        $repo = $this->createMock(HistoricoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('nope')->willReturn(null);
        $repo->expects($this->never())->method('deleteByUuid');

        $this->expectException(DomainException::class);

        $action = new DeleteHistoricoAction($repo);
        $action->execute('nope');
    }
}
