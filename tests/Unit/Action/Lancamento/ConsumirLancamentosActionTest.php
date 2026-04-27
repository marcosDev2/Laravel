<?php

namespace Tests\Unit\Action\Lancamento;

use App\Actions\Lancamento\ConsumirLancamentosAction;
use App\Actions\Lancamento\Contratos\ConsomeLancamentoProdutoInterface;
use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Actions\Lancamento\Factories\ConsumidorLancamentoFactory;
use App\Models\Faturamento\LancamentoItem;
use App\Models\Lancamento\Lancamento;
use App\Repositories\Lancamento\LancamentoItemRepository;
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
                $this->assertSame('lancamento-item-uuid', $data->lancamentoItemUuid);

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

        $lancamentoItemRepository = $this->createMock(LancamentoItemRepository::class);

        $lancamentoItemRepository->expects($this->once())
            ->method('findByUuidOrFail')
            ->with('lancamento-item-uuid')
            ->willReturn(tap(new LancamentoItem(), function (LancamentoItem $item): void {
                $lancamento = new Lancamento();
                $lancamento->forceFill(['produto_uuid' => 'produto-uuid']);
                $item->setRelation('lancamento', $lancamento);
            }));

        $action = new ConsumirLancamentosAction($validator, $factory, $lancamentoItemRepository);

        $result = $action->execute(new ConsumoLancamentoData('lancamento-item-uuid'));

        $this->assertSame(['sucesso' => 'consumido'], $result);
    }
}
