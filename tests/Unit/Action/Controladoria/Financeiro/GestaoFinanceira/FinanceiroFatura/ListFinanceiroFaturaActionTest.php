<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListFinanceiroFaturaAction;
use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Financeiro\StatusFaturaPersonalizado;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Controladoria\ParametroGlobalRepository;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\TestCase;

class ListFinanceiroFaturaActionTest extends TestCase
{
    private function makePaginator(array $items, int $perPage = 15): LengthAwarePaginator
    {
        $collection = new EloquentCollection($items);

        return new LengthAwarePaginator($collection, $collection->count(), $perPage, 1);
    }

    public function test_execute_returns_pago_as_status_personalizado_when_fatura_is_paid(): void
    {
        $statusPersonalizado = new StatusFaturaPersonalizado();
        $statusPersonalizado->uuid = 'status-uuid-1';
        $statusPersonalizado->descricao = 'Status antigo';

        $fatura = new FinanceiroFatura();
        $fatura->uuid = 'fatura-uuid-1';
        $fatura->pessoa_uuid = 'pessoa-uuid-1';
        $fatura->conta_fluxo_uuid = 'fluxo-uuid-1';
        $fatura->status = FaturaStatus::PAGA;
        $fatura->adiantamento = true;
        $fatura->status_fatura_personalizado_uuid = 'status-uuid-1';
        $fatura->setRelation('statusPersonalizado', $statusPersonalizado);

        $repo = $this->createMock(FinanceiroFaturaRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with(['per_page' => 50])
            ->willReturn($this->makePaginator([$fatura], 50));
        $repo->expects($this->once())
            ->method('getAdiantamentoCountByPessoa')
            ->with(['pessoa-uuid-1'])
            ->willReturn(['pessoa-uuid-1' => 0]);

        $paramRepo = $this->createMock(ParametroGlobalRepository::class);
        $paramRepo->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $action = new ListFinanceiroFaturaAction($repo, $paramRepo);
        $response = $action->execute(['per_page' => 50]);

        $item = $response->getCollection()->first();

        $this->assertSame('P', $item['status']);
        $this->assertSame('pago', $item['status_fatura_personalizado']);
        $this->assertTrue($item['adiantamento']);
        $this->assertSame('fluxo-uuid-1', $item['conta_fluxo_uuid']);
    }

    public function test_execute_keeps_custom_status_when_fatura_is_not_paid(): void
    {
        $statusPersonalizado = new StatusFaturaPersonalizado();
        $statusPersonalizado->uuid = 'status-uuid-2';
        $statusPersonalizado->descricao = 'Em analise';

        $fatura = new FinanceiroFatura();
        $fatura->uuid = 'fatura-uuid-2';
        $fatura->pessoa_uuid = 'pessoa-uuid-2';
        $fatura->conta_fluxo_uuid = 'fluxo-uuid-2';
        $fatura->status = FaturaStatus::ABERTA;
        $fatura->adiantamento = false;
        $fatura->status_fatura_personalizado_uuid = 'status-uuid-2';
        $fatura->setRelation('statusPersonalizado', $statusPersonalizado);

        $repo = $this->createMock(FinanceiroFaturaRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with([])
            ->willReturn($this->makePaginator([$fatura]));
        $repo->expects($this->once())
            ->method('getAdiantamentoCountByPessoa')
            ->with(['pessoa-uuid-2'])
            ->willReturn(['pessoa-uuid-2' => 0]);

        $paramRepo = $this->createMock(ParametroGlobalRepository::class);
        $paramRepo->expects($this->once())
            ->method('first')
            ->willReturn(null);

        $action = new ListFinanceiroFaturaAction($repo, $paramRepo);
        $response = $action->execute();

        $item = $response->getCollection()->first();

        $this->assertSame('A', $item['status']);
        $this->assertSame('Em analise', $item['status_fatura_personalizado']);
        $this->assertFalse($item['adiantamento']);
        $this->assertSame('fluxo-uuid-2', $item['conta_fluxo_uuid']);
    }
}
