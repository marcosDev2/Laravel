<?php

namespace Tests\Unit\Action\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\ListLancamentoAction;
use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class ListLancamentoActionTest extends TestCase
{
    public function test_execute_formats_each_lancamento_in_paginator(): void
    {
        $items = new Collection([
            $this->makeLancamento('uuid-1'),
            $this->makeLancamento('uuid-2'),
        ]);

        $paginator = new LengthAwarePaginator($items, $items->count(), 20, 1, ['path' => '/teste']);

        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('paginate')
            ->with(['empresa_uuid' => 'empresa'], 20)
            ->willReturn($paginator);

        $action = new class($repository) extends ListLancamentoAction {
            protected function formatLancamento(Lancamento $lancamento): array
            {
                return ['uuid' => $lancamento->uuid];
            }
        };

        $result = $action->execute(['empresa_uuid' => 'empresa'], 20);

        $this->assertSame([
            ['uuid' => 'uuid-1'],
            ['uuid' => 'uuid-2'],
        ], $result->getCollection()->all());
    }

    private function makeLancamento(string $uuid): Lancamento
    {
        $model = new Lancamento();
        $model->uuid = $uuid;
        return $model;
    }
}
