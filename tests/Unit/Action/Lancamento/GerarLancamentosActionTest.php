<?php

namespace Tests\Unit\Action\Lancamento;

use App\Actions\Lancamento\Contratos\GeraLancamentoProdutoInterface;
use App\Actions\Lancamento\DTOs\LancamentoData;
use App\Actions\Lancamento\Factories\GeradorLancamentoFactory;
use App\Actions\Lancamento\GerarLancamentosAction;
use App\Actions\Lancamento\Validators\ValidarLancamentoPadraoAction;
use Tests\TestCase;

class GerarLancamentosActionTest extends TestCase
{
    public function test_execute_validates_and_delegates_to_product_generator(): void
    {
        $validator = $this->createMock(ValidarLancamentoPadraoAction::class);
        $factory = $this->createMock(GeradorLancamentoFactory::class);
        $productAction = $this->createMock(GeraLancamentoProdutoInterface::class);

        $validator->expects($this->once())
            ->method('execute')
            ->with($this->callback(function (LancamentoData $data) {
                $this->assertSame('produto-uuid', $data->produtoUuid);
                $this->assertSame('12345', $data->numeroDoc);
                $this->assertSame(['arquivo-a'], $data->arquivos);

                return true;
            }))
            ->willReturnCallback(fn (LancamentoData $data) => $data->withResolvedContext(
                'usuario-uuid',
                'empresa-uuid',
                '12345678000199',
            ));

        $factory->expects($this->once())
            ->method('make')
            ->with('produto-uuid')
            ->willReturn($productAction);

        $productAction->expects($this->once())
            ->method('execute')
            ->with($this->callback(function (LancamentoData $data) {
                $this->assertSame('usuario-uuid', $data->usuarioUuid);
                $this->assertSame('empresa-uuid', $data->empresaUuid);
                $this->assertSame('12345678000199', $data->empresaCpfCnpj);

                return true;
            }))
            ->willReturn(['sucesso' => 'ok']);

        $action = new GerarLancamentosAction($validator, $factory);

        $result = $action->execute([
            'produto_uuid' => 'produto-uuid',
            'numero_doc' => '12345',
            'empresa_uuid' => 'empresa-payload',
        ], ['arquivo-a']);

        $this->assertSame(['sucesso' => 'ok'], $result);
    }
}
