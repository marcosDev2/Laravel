<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa\ListPrevisaoDespesaAction;
use App\Enums\PrevisaoDespesaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesa;
use App\Models\Crm\Pessoa;
use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\TestCase;

class ListPrevisaoDespesaActionTest extends TestCase
{
    private function makePaginator(array $items, int $perPage = 15): LengthAwarePaginator
    {
        $collection = new EloquentCollection($items);

        return new LengthAwarePaginator($collection, $collection->count(), $perPage, 1);
    }

    public function test_execute_returns_descricao_nome_fornecedor_and_tempo_indefinido_false(): void
    {
        $pessoa = new Pessoa();
        $pessoa->uuid = 'cba0f45e-a95d-4634-a4f7-469e8ed5a19f';
        $pessoa->nome = 'FORNECEDOR TESTE';

        $previsao = new PrevisaoDespesa();
        $previsao->uuid = 'cbf2b7b7-3f9d-49cc-9497-c89f5aaf39da';
        $previsao->pessoa_uuid = $pessoa->uuid;
        $previsao->empresa_uuid = '92a70917-7aa1-4aae-9f8f-342bf9778f05';
        $previsao->descricao = 'Conta de energia';
        $previsao->status = PrevisaoDespesaStatus::ATIVA;
        $previsao->tempo_indefinido = false;
        $previsao->quantidade_meses = 12;
        $previsao->valor_previsto = 250.75;
        $previsao->data_inicial_vencimento = '2026-01-10';
        $previsao->competencias_pendentes = 12;
        $previsao->competencias_efetivadas = 0;
        $previsao->setRelation('pessoa', $pessoa);

        $repo = $this->createMock(PrevisaoDespesaRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with([])
            ->willReturn($this->makePaginator([$previsao]));

        $action = new ListPrevisaoDespesaAction($repo);
        $response = $action->execute();

        $item = $response->getCollection()->first();

        $this->assertSame('Conta de energia', $item['descricao']);
        $this->assertSame('FORNECEDOR TESTE', $item['nome_fornecedor']);
        $this->assertFalse($item['tempo_indefinido']);
    }

    public function test_execute_marks_tempo_indefinido_true_when_flag_is_enabled(): void
    {
        $previsao = new PrevisaoDespesa();
        $previsao->uuid = 'd0983f6e-8ff6-4f00-b9b3-11a8db4f9362';
        $previsao->pessoa_uuid = '5d40f6ca-939c-45a8-ac3a-b0f36ebfa1b4';
        $previsao->empresa_uuid = '8fdbfef4-d9d4-41ea-b68a-a1ddf2917488';
        $previsao->descricao = 'Contrato sem prazo final';
        $previsao->status = PrevisaoDespesaStatus::ATIVA;
        $previsao->tempo_indefinido = true;
        $previsao->quantidade_meses = 12;
        $previsao->valor_previsto = 100.00;
        $previsao->data_inicial_vencimento = '2026-02-01';
        $previsao->competencias_pendentes = 1;
        $previsao->competencias_efetivadas = 0;

        $repo = $this->createMock(PrevisaoDespesaRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with([])
            ->willReturn($this->makePaginator([$previsao]));

        $action = new ListPrevisaoDespesaAction($repo);
        $response = $action->execute();

        $item = $response->getCollection()->first();

        $this->assertTrue($item['tempo_indefinido']);
    }
}
