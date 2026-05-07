<?php

namespace Tests\Unit\Action\Lancamento;

use App\Actions\Lancamento\Produtos\Frete\ConsumirLancamentoFreteAction;
use App\Actions\Lancamento\Produtos\Frete\GerarLancamentoFreteAction;
use App\Actions\Lancamento\Support\LancamentoProdutoMap;
use Tests\TestCase;

class LancamentoProdutoMapTest extends TestCase
{
    public function test_resolves_gerador_and_consumidor_for_frete_codigo(): void
    {
        $this->assertSame(GerarLancamentoFreteAction::class, LancamentoProdutoMap::gerador(' frete '));
        $this->assertSame(ConsumirLancamentoFreteAction::class, LancamentoProdutoMap::consumidor('FRETE'));
    }

    public function test_resolves_gerador_and_consumidor_for_frete_aliases(): void
    {
        $this->assertSame(GerarLancamentoFreteAction::class, LancamentoProdutoMap::gerador('FRETE_DIGITAL'));
        $this->assertSame(ConsumirLancamentoFreteAction::class, LancamentoProdutoMap::consumidor('FRETE_DIGITAL'));
        $this->assertSame(GerarLancamentoFreteAction::class, LancamentoProdutoMap::gerador('DOC_FRETE'));
        $this->assertSame(ConsumirLancamentoFreteAction::class, LancamentoProdutoMap::consumidor('DOC_FRETE'));
    }

    public function test_returns_null_for_unmapped_codigo(): void
    {
        $this->assertNull(LancamentoProdutoMap::gerador('OUTRO'));
        $this->assertNull(LancamentoProdutoMap::consumidor('OUTRO'));
    }
}
