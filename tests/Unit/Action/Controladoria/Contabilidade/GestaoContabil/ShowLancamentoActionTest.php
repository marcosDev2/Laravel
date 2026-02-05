<?php

namespace Tests\Unit\Action\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\ShowLancamentoAction;
use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use DomainException;
use PHPUnit\Framework\TestCase;

class ShowLancamentoActionTest extends TestCase
{
    public function test_execute_returns_formatted_lancamento(): void
    {
        $lancamento = new Lancamento();
        $lancamento->uuid = 'found-uuid';

        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findByUuid')
            ->with('found-uuid')
            ->willReturn($lancamento);

        $action = new class($repository) extends ShowLancamentoAction {
            protected function formatLancamento(Lancamento $lancamento): array
            {
                return ['uuid' => $lancamento->uuid];
            }
        };

        $result = $action->execute('found-uuid');

        $this->assertSame(['data' => ['uuid' => 'found-uuid']], $result);
    }

    public function test_execute_throws_exception_when_not_found(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findByUuid')
            ->with('missing')
            ->willReturn(null);

        $action = new ShowLancamentoAction($repository);

        $this->expectException(DomainException::class);
        $action->execute('missing');
    }
}
