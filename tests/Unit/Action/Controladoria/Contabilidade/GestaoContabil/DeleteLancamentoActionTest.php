<?php

namespace Tests\Unit\Action\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\DeleteLancamentoAction;
use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use DomainException;
use PHPUnit\Framework\TestCase;

class DeleteLancamentoActionTest extends TestCase
{
    public function test_execute_deletes_existing_lancamento(): void
    {
        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('lanc-uuid')
            ->willReturn(new Lancamento());

        $lancamentoRepo->expects($this->once())
            ->method('deleteByUuid')
            ->with('lanc-uuid');

        $action = new DeleteLancamentoAction($lancamentoRepo);
        $action->execute('lanc-uuid');
    }

    public function test_execute_throws_exception_when_lancamento_missing(): void
    {
        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('missing')
            ->willReturn(null);

        $action = new DeleteLancamentoAction($lancamentoRepo);

        $this->expectException(DomainException::class);
        $action->execute('missing');
    }
}
