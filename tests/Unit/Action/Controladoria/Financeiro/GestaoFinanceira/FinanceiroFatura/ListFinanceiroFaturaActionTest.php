<?php

namespace Tests\Unit\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListFinanceiroFaturaAction;
use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Financeiro\StatusFaturaPersonalizado;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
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
        $fatura->uuid_pessoa = 'empresa-pessoa-uuid-1';
        $fatura->pessoa_uuid = 'pessoa-uuid-1';
        $fatura->conta_fluxo_uuid = 'fluxo-uuid-1';
        $fatura->status = FaturaStatus::PAGA;
        $fatura->adiantamento = true;
        $fatura->renegociada = true;
        $fatura->observacao = null;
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
        $repo->expects($this->once())
            ->method('getSerialsByUuids')
            ->with([])
            ->willReturn([]);

        $paramRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $paramRepo->expects($this->once())
            ->method('getTaxasByUuidPessoas')
            ->with(['empresa-pessoa-uuid-1'])
            ->willReturn(['empresa-pessoa-uuid-1' => ['taxa_juros' => 2.5, 'taxa_multa' => 1.0]]);

        $action = new ListFinanceiroFaturaAction($repo, $paramRepo);
        $response = $action->execute(['per_page' => 50]);

        $item = $response->getCollection()->first();

        $this->assertSame('P', $item['status']);
        $this->assertSame('pago', $item['status_fatura_personalizado']);
        $this->assertTrue($item['adiantamento']);
        $this->assertTrue($item['renegociada']);
        $this->assertFalse($item['fatura_remanescente']);
        $this->assertNull($item['fatura_origem_uuid']);
        $this->assertNull($item['fatura_origem_serial']);
        $this->assertSame('fluxo-uuid-1', $item['conta_fluxo_uuid']);
    }

    public function test_execute_keeps_custom_status_when_fatura_is_not_paid(): void
    {
        $statusPersonalizado = new StatusFaturaPersonalizado();
        $statusPersonalizado->uuid = 'status-uuid-2';
        $statusPersonalizado->descricao = 'Em analise';

        $fatura = new FinanceiroFatura();
        $fatura->uuid = 'fatura-uuid-2';
        $fatura->uuid_pessoa = 'empresa-pessoa-uuid-2';
        $fatura->pessoa_uuid = 'pessoa-uuid-2';
        $fatura->conta_fluxo_uuid = 'fluxo-uuid-2';
        $fatura->status = FaturaStatus::ABERTA;
        $fatura->adiantamento = false;
        $fatura->renegociada = false;
        $fatura->observacao = 'Texto sem marcador de origem';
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
        $repo->expects($this->once())
            ->method('getSerialsByUuids')
            ->with([])
            ->willReturn([]);

        $paramRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $paramRepo->expects($this->once())
            ->method('getTaxasByUuidPessoas')
            ->with(['empresa-pessoa-uuid-2'])
            ->willReturn([]);

        $action = new ListFinanceiroFaturaAction($repo, $paramRepo);
        $response = $action->execute();

        $item = $response->getCollection()->first();

        $this->assertSame('A', $item['status']);
        $this->assertSame('Em analise', $item['status_fatura_personalizado']);
        $this->assertFalse($item['adiantamento']);
        $this->assertFalse($item['renegociada']);
        $this->assertFalse($item['fatura_remanescente']);
        $this->assertNull($item['fatura_origem_uuid']);
        $this->assertNull($item['fatura_origem_serial']);
        $this->assertSame('fluxo-uuid-2', $item['conta_fluxo_uuid']);
    }

    public function test_execute_uses_taxas_from_parametro_por_empresa_for_valor_juros_e_multa(): void
    {
        $fatura = new FinanceiroFatura();
        $fatura->uuid = 'fatura-uuid-3';
        $fatura->uuid_pessoa = 'empresa-pessoa-uuid-3';
        $fatura->pessoa_uuid = 'pessoa-uuid-3';
        $fatura->conta_fluxo_uuid = 'fluxo-uuid-3';
        $fatura->status = FaturaStatus::ABERTA;
        $fatura->vencimento = Carbon::now()->subDay()->toDateString();
        $fatura->valor = 1000;
        $fatura->adiantamento = false;
        $fatura->renegociada = false;
        $fatura->observacao = null;

        $repo = $this->createMock(FinanceiroFaturaRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with([])
            ->willReturn($this->makePaginator([$fatura]));
        $repo->expects($this->once())
            ->method('getAdiantamentoCountByPessoa')
            ->with(['pessoa-uuid-3'])
            ->willReturn(['pessoa-uuid-3' => 0]);
        $repo->expects($this->once())
            ->method('getSerialsByUuids')
            ->with([])
            ->willReturn([]);

        $paramRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $paramRepo->expects($this->once())
            ->method('getTaxasByUuidPessoas')
            ->with(['empresa-pessoa-uuid-3'])
            ->willReturn(['empresa-pessoa-uuid-3' => ['taxa_juros' => 2.5, 'taxa_multa' => 1.0]]);

        $action = new ListFinanceiroFaturaAction($repo, $paramRepo);
        $response = $action->execute();

        $item = $response->getCollection()->first();

        $this->assertSame(25.0, $item['valor_juros']);
        $this->assertSame(1.0, $item['valor_multa']);
        $this->assertSame('V', $item['status']);
        $this->assertFalse($item['renegociada']);
        $this->assertFalse($item['fatura_remanescente']);
        $this->assertNull($item['fatura_origem_uuid']);
        $this->assertNull($item['fatura_origem_serial']);
    }

    public function test_execute_marks_fatura_as_remanescente_when_marker_is_present(): void
    {
        $origemUuid = 'e459d8f5-cd58-4d1d-a93f-8f54333d8f56';
        $origemSerial = 67890;

        $fatura = new FinanceiroFatura();
        $fatura->uuid = 'fatura-uuid-4';
        $fatura->uuid_pessoa = 'empresa-pessoa-uuid-4';
        $fatura->pessoa_uuid = 'pessoa-uuid-4';
        $fatura->conta_fluxo_uuid = 'fluxo-uuid-4';
        $fatura->status = FaturaStatus::ABERTA;
        $fatura->adiantamento = false;
        $fatura->renegociada = false;
        $fatura->observacao = "Baixa parcial" . PHP_EOL . "[REMANESCENTE_BAIXA_ORIGEM:{$origemUuid}]";

        $repo = $this->createMock(FinanceiroFaturaRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with([])
            ->willReturn($this->makePaginator([$fatura]));
        $repo->expects($this->once())
            ->method('getAdiantamentoCountByPessoa')
            ->with(['pessoa-uuid-4'])
            ->willReturn(['pessoa-uuid-4' => 0]);
        $repo->expects($this->once())
            ->method('getSerialsByUuids')
            ->with([$origemUuid])
            ->willReturn([$origemUuid => $origemSerial]);

        $paramRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $paramRepo->expects($this->once())
            ->method('getTaxasByUuidPessoas')
            ->with(['empresa-pessoa-uuid-4'])
            ->willReturn([]);

        $action = new ListFinanceiroFaturaAction($repo, $paramRepo);
        $response = $action->execute();

        $item = $response->getCollection()->first();

        $this->assertTrue($item['fatura_remanescente']);
        $this->assertSame($origemUuid, $item['fatura_origem_uuid']);
        $this->assertSame($origemSerial, $item['fatura_origem_serial']);
    }

    public function test_execute_uses_serial_from_marker_without_repository_lookup(): void
    {
        $origemUuid = '6762f0dd-4cf7-4a67-a43d-9fc0b4341dbf';
        $origemSerial = 11223;

        $fatura = new FinanceiroFatura();
        $fatura->uuid = 'fatura-uuid-5';
        $fatura->uuid_pessoa = 'empresa-pessoa-uuid-5';
        $fatura->pessoa_uuid = 'pessoa-uuid-5';
        $fatura->conta_fluxo_uuid = 'fluxo-uuid-5';
        $fatura->status = FaturaStatus::ABERTA;
        $fatura->adiantamento = false;
        $fatura->renegociada = false;
        $fatura->observacao = "[REMANESCENTE_BAIXA_ORIGEM:{$origemUuid}][REMANESCENTE_BAIXA_ORIGEM_SERIAL:{$origemSerial}]";

        $repo = $this->createMock(FinanceiroFaturaRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with([])
            ->willReturn($this->makePaginator([$fatura]));
        $repo->expects($this->once())
            ->method('getAdiantamentoCountByPessoa')
            ->with(['pessoa-uuid-5'])
            ->willReturn(['pessoa-uuid-5' => 0]);
        $repo->expects($this->once())
            ->method('getSerialsByUuids')
            ->with([])
            ->willReturn([]);

        $paramRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $paramRepo->expects($this->once())
            ->method('getTaxasByUuidPessoas')
            ->with(['empresa-pessoa-uuid-5'])
            ->willReturn([]);

        $action = new ListFinanceiroFaturaAction($repo, $paramRepo);
        $response = $action->execute();

        $item = $response->getCollection()->first();

        $this->assertTrue($item['fatura_remanescente']);
        $this->assertSame($origemUuid, $item['fatura_origem_uuid']);
        $this->assertSame($origemSerial, $item['fatura_origem_serial']);
    }

    public function test_execute_resolves_serial_when_marker_uuid_is_uppercase(): void
    {
        $origemUuid = 'BC728BB4-6622-4164-8204-B1D194E63746';
        $origemSerial = 99887;

        $fatura = new FinanceiroFatura();
        $fatura->uuid = 'fatura-uuid-6';
        $fatura->uuid_pessoa = 'empresa-pessoa-uuid-6';
        $fatura->pessoa_uuid = 'pessoa-uuid-6';
        $fatura->conta_fluxo_uuid = 'fluxo-uuid-6';
        $fatura->status = FaturaStatus::ABERTA;
        $fatura->adiantamento = false;
        $fatura->renegociada = false;
        $fatura->observacao = "Baixa parcial\n[REMANESCENTE_BAIXA_ORIGEM:{$origemUuid}]";

        $repo = $this->createMock(FinanceiroFaturaRepository::class);
        $repo->expects($this->once())
            ->method('paginate')
            ->with([])
            ->willReturn($this->makePaginator([$fatura]));
        $repo->expects($this->once())
            ->method('getAdiantamentoCountByPessoa')
            ->with(['pessoa-uuid-6'])
            ->willReturn(['pessoa-uuid-6' => 0]);
        $repo->expects($this->once())
            ->method('getSerialsByUuids')
            ->with([$origemUuid])
            ->willReturn([strtolower($origemUuid) => $origemSerial]);

        $paramRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $paramRepo->expects($this->once())
            ->method('getTaxasByUuidPessoas')
            ->with(['empresa-pessoa-uuid-6'])
            ->willReturn([]);

        $action = new ListFinanceiroFaturaAction($repo, $paramRepo);
        $response = $action->execute();

        $item = $response->getCollection()->first();

        $this->assertTrue($item['fatura_remanescente']);
        $this->assertSame($origemUuid, $item['fatura_origem_uuid']);
        $this->assertSame($origemSerial, $item['fatura_origem_serial']);
    }
}
