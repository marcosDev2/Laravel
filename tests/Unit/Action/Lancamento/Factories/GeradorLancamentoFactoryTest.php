<?php

namespace Tests\Unit\Action\Lancamento\Factories;

use App\Actions\Lancamento\Factories\GeradorLancamentoFactory;
use App\Actions\Lancamento\Produtos\Frete\GerarLancamentoFreteAction;
use App\Repositories\Lancamento\LancamentoRepository;
use RuntimeException;
use Tests\TestCase;

class GeradorLancamentoFactoryTest extends TestCase
{
    public function test_make_resolves_gerador_from_container(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findProdutoServicoByUuid')
            ->with('produto-uuid')
            ->willReturn((object) [
                'codigo' => 'FRETE',
                'ativo' => true,
            ]);

        $resolvedAction = $this->createMock(GerarLancamentoFreteAction::class);
        app()->instance(GerarLancamentoFreteAction::class, $resolvedAction);

        $factory = new GeradorLancamentoFactory($repository);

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

        $factory = new GeradorLancamentoFactory($repository);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('O produto informado nao esta ativo.');

        $factory->make('produto-uuid');
    }

    public function test_make_rejects_missing_generator_mapping(): void
    {
        $repository = $this->createMock(LancamentoRepository::class);
        $repository->expects($this->once())
            ->method('findProdutoServicoByUuid')
            ->with('produto-uuid')
            ->willReturn((object) [
                'codigo' => 'SEM_MAPA',
                'ativo' => true,
            ]);

        $factory = new GeradorLancamentoFactory($repository);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Nao existe gerador cadastrado para o produto informado.');

        $factory->make('produto-uuid');
    }

    public function test_make_resolves_gerador_by_product_name_when_codigo_is_legacy(): void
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

        $resolvedAction = $this->createMock(GerarLancamentoFreteAction::class);
        app()->instance(GerarLancamentoFreteAction::class, $resolvedAction);

        $factory = new GeradorLancamentoFactory($repository);

        $this->assertSame($resolvedAction, $factory->make('produto-uuid'));
    }
}
