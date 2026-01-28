<?php

namespace Tests\Unit\Actions\Controladoria\OperacaoPadrao;

use App\Actions\Controladoria\OperacaoPadrao\CreateOperacaoPadraoAction;
use App\Models\Controladoria\OperacaoPadrao;
use App\Models\Controladoria\OperacaoPadraoEmpresa;
use App\Repositories\Controladoria\OperacaoPadraoRepository;
use App\Services\Controladoria\OperacaoPadraoEmpresaService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PHPUnit\Framework\TestCase;

class CreateOperacaoPadraoActionTest extends TestCase
{
    public function test_execute_persists_operacao_with_expected_payload(): void
    {
        $operacao = new class extends OperacaoPadrao {
            public array $loaded = [];
            public function load($relations): self
            {
                $payload = func_num_args() > 1 ? func_get_args() : [$relations];
                $this->loaded[] = $payload;
                return $this;
            }
        };
        $operacao->setRelation('empresas', new EloquentCollection());

        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->expects($this->once())
            ->method('create')
            ->with($this->callback(function (array $payload) {
                $this->assertArrayHasKey('uuid', $payload);
                $this->assertSame('Nova Operacao', $payload['descricao']);
                $this->assertTrue($payload['precisa_fluxo']);
                $this->assertFalse($payload['ativo']);
                return true;
            }))
            ->willReturn($operacao);

        $empresaService = $this->createMock(OperacaoPadraoEmpresaService::class);
        $empresaService->expects($this->once())
            ->method('create')
            ->with($operacao, ['empresa_uuid' => 'emp-1', 'historico_uuid' => 'hist-1'])
            ->willReturn(new OperacaoPadraoEmpresa());

        $action = new CreateOperacaoPadraoAction($repo, $empresaService);
        $result = $action->execute([
            'descricao' => 'Nova Operacao',
            'precisa_fluxo' => true,
            'ativo' => false,
            'empresas' => [
                ['empresa_uuid' => 'emp-1', 'historico_uuid' => 'hist-1'],
            ],
        ]);

        $this->assertSame($operacao, $result);
        $this->assertNotEmpty($operacao->loaded);
    }

    public function test_execute_invokes_empresa_service_for_each_empresa_payload(): void
    {
        $operacao = new class extends OperacaoPadrao {
            public function load($relations): self
            {
                return $this;
            }
        };
        $operacao->setRelation('empresas', new EloquentCollection());

        $repo = $this->createMock(OperacaoPadraoRepository::class);
        $repo->method('create')->willReturn($operacao);

        $empresaPayloads = [
            ['empresa_uuid' => 'emp-1', 'historico_uuid' => 'hist-1'],
            ['empresa_uuid' => 'emp-2', 'historico_uuid' => 'hist-2'],
        ];

        $empresaService = $this->createMock(OperacaoPadraoEmpresaService::class);
        $callIndex = 0;
        $empresaService->expects($this->exactly(2))
            ->method('create')
            ->willReturnCallback(function ($receivedOperacao, array $payload) use ($operacao, $empresaPayloads, &$callIndex) {
                $this->assertSame($operacao, $receivedOperacao);
                $this->assertSame($empresaPayloads[$callIndex], $payload);
                $callIndex++;
                return new OperacaoPadraoEmpresa();
            });

        $action = new CreateOperacaoPadraoAction($repo, $empresaService);
        $action->execute([
            'descricao' => 'Operacao',
            'empresas' => $empresaPayloads,
        ]);
    }
}
