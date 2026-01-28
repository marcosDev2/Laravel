<?php

namespace Tests\Unit\Actions\Controladoria\OperacaoPadrao;

use App\Actions\Controladoria\OperacaoPadrao\UpdateOperacaoPadraoAction;
use App\Models\Controladoria\OperacaoPadrao;
use App\Models\Controladoria\OperacaoPadraoEmpresa;
use App\Repositories\Controladoria\OperacaoPadraoRepository;
use App\Services\Controladoria\OperacaoPadraoEmpresaService;
use DomainException;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

class UpdateOperacaoPadraoActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $container = new Container();
        Facade::setFacadeApplication($container);
        $container->instance('db', new FakeDatabaseManager());
    }

    protected function tearDown(): void
    {
        Facade::setFacadeApplication(null);
        Facade::clearResolvedInstance('db');
        parent::tearDown();
    }

    public function test_execute_updates_fields_and_syncs_empresas(): void
    {
        $operacao = new class extends OperacaoPadrao {
            public bool $saved = false;
            public bool $freshCalled = false;
            public array $loadedRelations = [];
            public function save(array $options = [])
            {
                $this->saved = true;
                return true;
            }
            public function fresh($with = [])
            {
                $this->freshCalled = true;
                return $this;
            }
            public function load($relations)
            {
                $payload = func_num_args() > 1 ? func_get_args() : [$relations];
                $this->loadedRelations[] = $payload;
                return $this;
            }
        };
        $operacao->descricao = 'Atual';
        $operacao->ativo = true;
        $operacao->precisa_fluxo = false;

        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('uuid-op')->willReturn($operacao);

        $empresaService = $this->createMock(OperacaoPadraoEmpresaService::class);
        $empresaPayloads = [
            ['uuid' => 'pivot-1'],
            ['empresa_uuid' => 'nova', 'historico_uuid' => 'hist'],
        ];
        $callIndex = 0;
        $empresaService->expects($this->exactly(2))
            ->method('syncFromPayload')
            ->willReturnCallback(function ($receivedOperacao, array $payload) use ($operacao, $empresaPayloads, &$callIndex) {
                $this->assertSame($operacao, $receivedOperacao);
                $this->assertSame($empresaPayloads[$callIndex], $payload);
                $callIndex++;
                return new OperacaoPadraoEmpresa();
            });

        $action = new UpdateOperacaoPadraoAction($repo, $empresaService);
        $result = $action->execute('uuid-op', [
            'descricao' => 'Nova Descricao',
            'ativo' => false,
            'precisa_fluxo' => true,
            'empresas' => $empresaPayloads,
        ]);

        $this->assertSame($operacao, $result);
        $this->assertTrue($operacao->saved);
        $this->assertTrue($operacao->freshCalled);
        $this->assertNotEmpty($operacao->loadedRelations);
        $this->assertSame('Nova Descricao', $operacao->descricao);
        $this->assertFalse($operacao->ativo);
        $this->assertTrue($operacao->precisa_fluxo);
    }

    public function test_execute_skips_empresas_sync_when_payload_is_empty(): void
    {
        $operacao = new class extends OperacaoPadrao {
            public function save(array $options = [])
            {
                return true;
            }
            public function fresh($with = [])
            {
                return $this;
            }
            public function load($relations)
            {
                return $this;
            }
        };

        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->method('findByUuid')->willReturn($operacao);

        $empresaService = $this->createMock(OperacaoPadraoEmpresaService::class);
        $empresaService->expects($this->never())->method('syncFromPayload');

        $action = new UpdateOperacaoPadraoAction($repo, $empresaService);
        $action->execute('uuid', ['descricao' => 'Teste']);
    }

    public function test_execute_throws_exception_when_operacao_not_found(): void
    {
        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->expects($this->once())->method('findByUuid')->with('missing')->willReturn(null);

        $action = new UpdateOperacaoPadraoAction($repo, $this->createMock(OperacaoPadraoEmpresaService::class));

        $this->expectException(DomainException::class);
        $action->execute('missing', []);
    }
}

class FakeDatabaseManager
{
    public int $transactionCalls = 0;

    public function connection($name = null): self
    {
        return $this;
    }

    public function transaction(callable $callback, int $attempts = 1)
    {
        $this->transactionCalls++;
        return $callback();
    }
}
