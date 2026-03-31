<?php

namespace Tests\Unit\Action\Lancamento;

use App\Actions\Lancamento\ConsumirLancamentosAction;
use App\Actions\Lancamento\Contratos\ConsomeLancamentoProdutoInterface;
use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Actions\Lancamento\Factories\ConsumidorLancamentoFactory;
use App\Actions\Lancamento\Validators\ValidarConsumoLancamentoPadraoAction;
use Tests\TestCase;

class ConsumirLancamentosActionTest extends TestCase
{
    public function test_execute_validates_and_delegates_to_product_consumer(): void
    {
        $validator = $this->createMock(ValidarConsumoLancamentoPadraoAction::class);
        $factory = $this->createMock(ConsumidorLancamentoFactory::class);
        $productAction = $this->createMock(ConsomeLancamentoProdutoInterface::class);

        $validator->expects($this->once())
            ->method('execute')
            ->with($this->callback(function (ConsumoLancamentoData $data) {
                $this->assertSame('produto-uuid', $data->produtoUuid);
                $this->assertSame('lancamento-uuid', $data->lancamentoUuid);

                return true;
            }))
            ->willReturnArgument(0);

        $factory->expects($this->once())
            ->method('make')
            ->with('produto-uuid')
            ->willReturn($productAction);

        $productAction->expects($this->once())
            ->method('execute')
            ->with($this->isInstanceOf(ConsumoLancamentoData::class))
            ->willReturn(['sucesso' => 'consumido']);

        $action = new ConsumirLancamentosAction($validator, $factory);

        $result = $action->execute(new ConsumoLancamentoData('produto-uuid', 'lancamento-uuid'));

        $this->assertSame(['sucesso' => 'consumido'], $result);
    }
}
