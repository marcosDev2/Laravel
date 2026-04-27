<?php

namespace Tests\Unit\Action\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\TestContabilizacaoRotinaAction;
use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorOperacaoPadraoService;
use DomainException;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class TestContabilizacaoRotinaActionTest extends TestCase
{
    public function test_execute_contabiliza_com_payload_enxuto(): void
    {
        $service = $this->createMock(ContabilizacaoPorOperacaoPadraoService::class);
        $service->expects($this->once())
            ->method('contabilizar')
            ->with($this->callback(function (array $payload) {
                $this->assertSame('empresa-1', $payload['uuid_pessoa']);
                $this->assertSame('pessoa-1', $payload['pessoa_uuid']);
                $this->assertSame('op-teste', $payload['operacao_padrao_empresa_uuid']);
                $this->assertSame(200.0, $payload['valor']);
                $this->assertSame('DOC-1', $payload['documento']);
                $this->assertSame('2026-02-19', $payload['data_lancamento']);
                return true;
            }))
            ->willReturn($this->makeLancamento('lanc-1', 'empresa-1', 'hist-1', 'debito-1', 'credito-1', '200.00'));

        $action = new class($service) extends TestContabilizacaoRotinaAction {
            protected function resolveOperacaoPadraoUuid(): string
            {
                return 'op-teste';
            }
        };

        $result = $action->execute([
            'uuid_pessoa' => 'empresa-1',
            'pessoa_uuid' => 'pessoa-1',
            'valor_a_contabilizar' => 200,
            'documento' => 'DOC-1',
            'data_lancamento' => '2026-02-19',
        ]);

        $this->assertSame('lanc-1', $result['data']['lancamento_uuid']);
        $this->assertSame('hist-1', $result['data']['historico_uuid_utilizado']);
        $this->assertSame('debito-1', $result['data']['conta_debito_uuid_utilizada']);
        $this->assertSame('credito-1', $result['data']['conta_credito_uuid_utilizada']);
    }

    public function test_execute_throws_exception_when_operacao_not_configured(): void
    {
        $service = $this->createMock(ContabilizacaoPorOperacaoPadraoService::class);
        $service->expects($this->never())->method('contabilizar');

        $action = new class($service) extends TestContabilizacaoRotinaAction {
            protected function resolveOperacaoPadraoUuid(): string
            {
                throw new DomainException('Defina a OPERACAO_PADRAO_EMPRESA_ROTINA_TESTE_UUID no código da rotina.');
            }
        };

        $this->expectException(DomainException::class);
        $action->execute([
            'uuid_pessoa' => 'empresa-1',
            'valor_a_contabilizar' => 100,
        ]);
    }

    private function makeLancamento(
        string $lancamentoUuid,
        string $empresaUuid,
        string $historicoUuid,
        string $contaDebitoUuid,
        string $contaCreditoUuid,
        string $valor
    ): Lancamento {
        $lancamento = new Lancamento();
        $lancamento->uuid = $lancamentoUuid;
        $lancamento->empresa_uuid = $empresaUuid;

        $debito = new LancamentoDetalhado();
        $debito->historico_uuid = $historicoUuid;
        $debito->conta_uuid = $contaDebitoUuid;
        $debito->tipo_lancamento_detalhado = LancamentoDetalhado::TIPO_DEBITO;
        $debito->valor = $valor;

        $credito = new LancamentoDetalhado();
        $credito->historico_uuid = $historicoUuid;
        $credito->conta_uuid = $contaCreditoUuid;
        $credito->tipo_lancamento_detalhado = LancamentoDetalhado::TIPO_CREDITO;
        $credito->valor = $valor;

        $lancamento->setRelation('detalhes', new Collection([$debito, $credito]));

        return $lancamento;
    }
}
