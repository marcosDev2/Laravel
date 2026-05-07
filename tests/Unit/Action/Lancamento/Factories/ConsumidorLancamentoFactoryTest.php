<?php

namespace Tests\Unit\Action\Lancamento\Factories;

use App\Actions\Lancamento\Factories\ConsumidorLancamentoFactory;
use App\Actions\Lancamento\Produtos\Frete\ConsumirLancamentoFreteAction;
use App\Repositories\Lancamento\LancamentoRepository;
use RuntimeException;
use Tests\TestCase;

class ConsumidorLancamentoFactoryTest extends TestCase
{
    public function test_make_resolves_consumidor_from_container(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findProdutoServicoByUuid')
            ->with('produto-uuid')
            ->willReturn((object) [
                'codigo' => 'FRETE',
                'ativo' => true,
            ]);

        $resolvedAction = $this->createMock(ConsumirLancamentoFreteAction::class);
        app()->instance(ConsumirLancamentoFreteAction::class, $resolvedAction);

        $factory = new ConsumidorLancamentoFactory($repository);

        $this->assertSame($resolvedAction, $factory->make('produto-uuid'));
    }

    public function test_make_resolves_consumidor_for_frete_digital_alias(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findProdutoServicoByUuid')
            ->with('produto-uuid')
            ->willReturn((object) [
                'codigo' => 'FRETE_DIGITAL',
                'ativo' => true,
            ]);

        $resolvedAction = $this->createMock(ConsumirLancamentoFreteAction::class);
        app()->instance(ConsumirLancamentoFreteAction::class, $resolvedAction);

        $factory = new ConsumidorLancamentoFactory($repository);

        $this->assertSame($resolvedAction, $factory->make('produto-uuid'));
    }

    public function test_make_resolves_consumidor_by_product_name_when_codigo_is_legacy(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findProdutoServicoByUuid')
            ->with('produto-uuid')
            ->willReturn((object) [
                'codigo' => 'SEM_MAPA',
                'nome' => 'FRETE DIGITAL',
                'ativo' => true,
            ]);

        $resolvedAction = $this->createMock(ConsumirLancamentoFreteAction::class);
        app()->instance(ConsumirLancamentoFreteAction::class, $resolvedAction);

        $factory = new ConsumidorLancamentoFactory($repository);

        $this->assertSame($resolvedAction, $factory->make('produto-uuid'));
    }

    public function test_make_rejects_inactive_product(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findProdutoServicoByUuid')
            ->with('produto-uuid')
            ->willReturn((object) [
                'codigo' => 'FRETE',
                'ativo' => false,
            ]);

        $factory = new ConsumidorLancamentoFactory($repository);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('O produto informado nao esta ativo.');

        $factory->make('produto-uuid');
    }

    public function test_make_rejects_missing_consumption_flow(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findProdutoServicoByUuid')
            ->with('produto-uuid')
            ->willReturn((object) [
                'codigo' => 'SEM_MAPA',
                'ativo' => true,
            ]);

        $factory = new ConsumidorLancamentoFactory($repository);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Fluxo de consumo ainda nao implementado.');

        $factory->make('produto-uuid');
    }
}
