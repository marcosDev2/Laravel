<?php

namespace Tests\Unit\Actions\Controladoria\OperacaoPadrao;

use App\Actions\Controladoria\OperacaoPadrao\DeleteOperacaoPadraoAction;
use App\Models\Controladoria\OperacaoPadrao;
use App\Repositories\Controladoria\OperacaoPadraoRepository;
use DomainException;
use PHPUnit\Framework\TestCase;

class DeleteOperacaoPadraoActionTest extends TestCase
{
    public function test_execute_calls_repository_delete_when_operacao_exists(): void
    {
        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('uuid')->willReturn(new OperacaoPadrao());
        $repo->expects($this->once())->method('deleteByUuid')->with('uuid');

        $action = new DeleteOperacaoPadraoAction($repo);
        $action->execute('uuid');
    }

    public function test_execute_throws_exception_when_operacao_not_found(): void
    {
        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('missing')->willReturn(null);
        $repo->expects($this->never())->method('deleteByUuid');

        $action = new DeleteOperacaoPadraoAction($repo);

        $this->expectException(DomainException::class);
        $action->execute('missing');
    }
}
