<?php

namespace Tests\Unit\Actions\Controladoria\OperacaoPadrao;

use App\Actions\Controladoria\OperacaoPadrao\ListOperacaoPadraoAction;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\OperacaoPadrao;
use App\Models\Controladoria\OperacaoPadraoEmpresa;
use App\Repositories\Controladoria\OperacaoPadraoRepository;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\TestCase;

class ListOperacaoPadraoActionTest extends TestCase
{
    private function makePaginator(array $items, int $perPage = 15): LengthAwarePaginator
    {
        $collection = new EloquentCollection($items);
        return new LengthAwarePaginator($collection, $collection->count(), $perPage, 1);
    }

    public function test_execute_calls_repository_with_passed_per_page(): void
    {
        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with(['per_page' => 50])
            ->willReturn($this->makePaginator([], 50));

        $action = new ListOperacaoPadraoAction($repo);
        $action->execute(['per_page' => 50]);
    }

    public function test_execute_calls_repository_with_pessoa_uuid_filter(): void
    {
        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with([
                'per_page' => 30,
                'pessoa_uuid' => '4f87d958-2a02-4bdf-bf05-5cbbded093a9',
            ])
            ->willReturn($this->makePaginator([], 30));

        $action = new ListOperacaoPadraoAction($repo);
        $action->execute([
            'per_page' => 30,
            'pessoa_uuid' => '4f87d958-2a02-4bdf-bf05-5cbbded093a9',
        ]);
    }

    public function test_execute_transforms_operacoes_and_includes_pivot_uuid_when_available(): void
    {
        $historico = new Historico();
        $historico->descricao = 'Historico Receita';

        $pivot = new OperacaoPadraoEmpresa();
        $pivot->uuid = 'pivot-uuid';
        $pivot->setRelation('historico', $historico);

        $operacao = new OperacaoPadrao();
        $operacao->id = 10;
        $operacao->uuid = 'op-uuid';
        $operacao->descricao = 'Operacao Receita';
        $operacao->precisa_fluxo = 1;
        $operacao->setRelation('empresas', new EloquentCollection([$pivot]));

        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$operacao]));

        $action = new ListOperacaoPadraoAction($repo);
        $response = $action->execute();

        $item = $response->getCollection()->first();
        $this->assertSame(10, $item['id']);
        $this->assertSame('Operacao Receita', $item['descricao']);
        $this->assertTrue($item['precisa_fluxo']);
        $this->assertSame('Historico Receita', $item['historico']);
        $this->assertSame('op-uuid', $item['operacao_padrao_uuid']);
        $this->assertSame('pivot-uuid', $item['operacao_padrao_empresa_uuid']);
    }

    public function test_execute_defaults_historico_to_na_when_operacao_has_no_pivots(): void
    {
        $operacao = new OperacaoPadrao();
        $operacao->id = 99;
        $operacao->uuid = 'sem-pivot';
        $operacao->descricao = 'Sem Pivot';
        $operacao->precisa_fluxo = 0;
        $operacao->setRelation('empresas', new EloquentCollection());

        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$operacao]));

        $action = new ListOperacaoPadraoAction($repo);
        $response = $action->execute();

        $item = $response->getCollection()->first();
        $this->assertSame('N/A', $item['historico']);
        $this->assertArrayNotHasKey('operacao_padrao_empresa_uuid', $item);
        $this->assertFalse($item['precisa_fluxo']);
    }

    public function test_execute_uses_vinculo_matching_filtered_pessoa_uuid(): void
    {
        $historicoA = new Historico();
        $historicoA->descricao = 'Historico A';
        $historicoB = new Historico();
        $historicoB->descricao = 'Historico B';

        $empresaA = new \App\Models\Crm\Empresa();
        $empresaA->pessoa_uuid = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa';
        $empresaB = new \App\Models\Crm\Empresa();
        $empresaB->pessoa_uuid = 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb';

        $pivotA = new OperacaoPadraoEmpresa();
        $pivotA->uuid = 'pivot-a';
        $pivotA->setRelation('empresa', $empresaA);
        $pivotA->setRelation('historico', $historicoA);

        $pivotB = new OperacaoPadraoEmpresa();
        $pivotB->uuid = 'pivot-b';
        $pivotB->setRelation('empresa', $empresaB);
        $pivotB->setRelation('historico', $historicoB);

        $operacao = new OperacaoPadrao();
        $operacao->id = 1;
        $operacao->uuid = 'op-uuid-1';
        $operacao->descricao = 'Operacao';
        $operacao->precisa_fluxo = true;
        $operacao->setRelation('empresas', new EloquentCollection([$pivotA, $pivotB]));

        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->method('paginate')->willReturn($this->makePaginator([$operacao]));

        $action = new ListOperacaoPadraoAction($repo);
        $response = $action->execute([
            'pessoa_uuid' => 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb',
        ]);

        $item = $response->getCollection()->first();
        $this->assertSame('Historico B', $item['historico']);
        $this->assertSame('pivot-b', $item['operacao_padrao_empresa_uuid']);
    }
}
