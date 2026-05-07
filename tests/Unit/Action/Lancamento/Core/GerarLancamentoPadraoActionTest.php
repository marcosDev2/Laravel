<?php

namespace Tests\Unit\Action\Lancamento\Core;

use App\Actions\Lancamento\Anexos\FormatLancamentoAnexoPayload;
use App\Actions\Lancamento\Core\GerarLancamentoPadraoAction;
use App\Actions\Lancamento\DTOs\LancamentoData;
use App\Enums\LancamentoBeneficiarioStatus;
use App\Enums\LancamentoStatus;
use App\Models\Faturamento\LancamentoItem;
use App\Repositories\Faturamento\ConferenciaLogRepository;
use App\Repositories\Lancamento\LancamentoItemRepository;
use App\Repositories\Lancamento\LancamentoRepository;
use App\Services\Arquivos\ArquivoStorageService;
use App\Services\Lancamento\LancamentoItemLiberadoService;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class GerarLancamentoPadraoActionTest extends TestCase
{
    public function test_execute_creates_lancamento_item_and_log_without_arquivos(): void
    {
        $lancamentoRepository = $this->createMock(LancamentoRepository::class);
        $itemRepository = $this->createMock(LancamentoItemRepository::class);
        $logRepository = $this->createMock(ConferenciaLogRepository::class);
        $storageService = $this->createMock(ArquivoStorageService::class);
        $liberadoService = $this->createMock(LancamentoItemLiberadoService::class);

        $liberadoService->expects($this->once())
            ->method('isLiberado')
            ->with('tipo-documento-uuid')
            ->willReturn(false);

        $lancamentoRepository->expects($this->once())
            ->method('createLancamento')
            ->with($this->callback(function (array $data) {
                $this->assertSame('12345', $data['numero_doc']);
                $this->assertSame('produto-uuid', $data['produto_uuid']);

                return true;
            }))
            ->willReturn('lancamento-uuid');

        $itemRepository->expects($this->once())
            ->method('createItem')
            ->with($this->callback(function (array $data) {
                $this->assertSame(0, $data['valor']);
                $this->assertSame(LancamentoStatus::DIGITALIZACAO->value, $data['lancamento_status']);
                $this->assertSame(LancamentoBeneficiarioStatus::DISPONIVEL->value, $data['lancamento_beneficiario_status']);
                $this->assertFalse($data['liberado']);

                return true;
            }))
            ->willReturn($this->createLancamentoItemStub('item-uuid', false));

        $logRepository->expects($this->once())
            ->method('create')
            ->with($this->callback(function (array $data) {
                $this->assertSame('item-uuid', $data['lancamento_item_uuid']);
                $this->assertSame('usuario-uuid', $data['usuario_uuid']);

                return true;
            }));

        $storageService->expects($this->never())
            ->method('storeMany');

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        $action = new GerarLancamentoPadraoAction(
            $lancamentoRepository,
            $itemRepository,
            $logRepository,
            $storageService,
            $liberadoService,
            new FormatLancamentoAnexoPayload,
        );

        $response = $action->execute(new LancamentoData(
            produtoUuid: 'produto-uuid',
            numeroDoc: '12345',
            empresaUuid: 'empresa-uuid',
            transportadoraUuid: 'transportadora-uuid',
            tipoDocumentoUuid: 'tipo-documento-uuid',
            valor: null,
            pesoChegada: null,
            arquivos: [],
            usuarioUuid: 'usuario-uuid',
            empresaCpfCnpj: '12345678000199',
        ));

        $this->assertSame('Documento lancado com sucesso!', $response['sucesso']);
        $this->assertSame('item-uuid', $response['lancamento_uuid']);
    }

    public function test_execute_creates_operacao_when_arquivos_are_present(): void
    {
        $lancamentoRepository = $this->createMock(LancamentoRepository::class);
        $itemRepository = $this->createMock(LancamentoItemRepository::class);
        $logRepository = $this->createMock(ConferenciaLogRepository::class);
        $storageService = $this->createMock(ArquivoStorageService::class);
        $liberadoService = $this->createMock(LancamentoItemLiberadoService::class);

        $liberadoService->expects($this->once())
            ->method('isLiberado')
            ->with('tipo-documento-uuid')
            ->willReturn(true);

        $lancamentoRepository->expects($this->once())
            ->method('createLancamento')
            ->willReturn('lancamento-uuid');

        $itemRepository->expects($this->once())
            ->method('createItem')
            ->willReturn($this->createLancamentoItemStub('item-uuid', true));

        $storageService->expects($this->once())
            ->method('storeMany')
            ->willReturn([
                ['stored_name' => 'arquivo-1.pdf'],
            ]);

        $logRepository->expects($this->once())
            ->method('create');

        $anexosTable = Mockery::mock();
        $anexosTable->shouldReceive('insert')->once();

        $operacoesTable = Mockery::mock();
        $operacoesTable->shouldReceive('insert')->once();

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });
        DB::shouldReceive('table')->with('lancamento.lancamento_anexos')->andReturn($anexosTable);
        DB::shouldReceive('table')->with('lancamento.operacoes')->andReturn($operacoesTable);

        $action = new GerarLancamentoPadraoAction(
            $lancamentoRepository,
            $itemRepository,
            $logRepository,
            $storageService,
            $liberadoService,
            new FormatLancamentoAnexoPayload,
        );

        $response = $action->execute(new LancamentoData(
            produtoUuid: 'produto-uuid',
            numeroDoc: '12345',
            empresaUuid: 'empresa-uuid',
            transportadoraUuid: 'transportadora-uuid',
            tipoDocumentoUuid: 'tipo-documento-uuid',
            valor: 99.9,
            pesoChegada: null,
            arquivos: [Mockery::mock()],
            usuarioUuid: 'usuario-uuid',
            empresaCpfCnpj: '12345678000199',
        ));

        $this->assertSame('Documento lancado com sucesso!', $response['sucesso']);
    }

    private function createLancamentoItemStub(string $uuid, bool $liberado): LancamentoItem
    {
        $item = new LancamentoItem;
        $item->forceFill([
            'uuid' => $uuid,
            'liberado' => $liberado,
        ]);

        return $item;
    }
}
