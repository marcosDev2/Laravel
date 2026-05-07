<?php

namespace App\Actions\Lancamento\Support;

use App\Actions\Lancamento\Produtos\Frete\ConsumirLancamentoFreteAction;
use App\Actions\Lancamento\Produtos\Frete\GerarLancamentoFreteAction;

final class LancamentoProdutoMap
{
    private const GERADORES = [
        'FRETE' => GerarLancamentoFreteAction::class,
        'FRETE_DIGITAL' => GerarLancamentoFreteAction::class,
        'FRETE DIGITAL' => GerarLancamentoFreteAction::class,
        'DOC_FRETE' => GerarLancamentoFreteAction::class,
    ];

    private const CONSUMIDORES = [
        'FRETE' => ConsumirLancamentoFreteAction::class,
        'FRETE_DIGITAL' => ConsumirLancamentoFreteAction::class,
        'FRETE DIGITAL' => ConsumirLancamentoFreteAction::class,
        'DOC_FRETE' => ConsumirLancamentoFreteAction::class,
    ];

    public static function gerador(?string $codigo): ?string
    {
        return self::GERADORES[self::normalize($codigo)] ?? null;
    }

    public static function consumidor(?string $codigo): ?string
    {
        return self::CONSUMIDORES[self::normalize($codigo)] ?? null;
    }

    private static function normalize(?string $codigo): string
    {
        return strtoupper(trim((string) $codigo));
    }
}
