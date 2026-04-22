<?php

namespace Database\Seeders\Faturamento;

use Database\Seeders\Comercial\ComercialSeedHelper;

class FaturaOperacionalSeedHelper
{
    public const REFERENCIA_DATA = '2026-04-06';
    public const TOTAL_ITENS_EMISSAO = 12;
    public const TOTAL_ITENS_CONSUMO = 12;
    public const TOTAL_OPERACOES_EMISSAO = 6;
    public const TOTAL_OPERACOES_CONSUMO = 7;

    public const PARAMETRO_EMISSAO = 'faturamento.operacional.parametro.emissao';
    public const PARAMETRO_CONSUMO = 'faturamento.operacional.parametro.consumo';

    public const LANCAMENTO_EMISSAO_1 = 'faturamento.operacional.lancamento.emissao.1';
    public const LANCAMENTO_EMISSAO_2 = 'faturamento.operacional.lancamento.emissao.2';
    public const LANCAMENTO_CONSUMO_1 = 'faturamento.operacional.lancamento.consumo.1';
    public const LANCAMENTO_CONSUMO_2 = 'faturamento.operacional.lancamento.consumo.2';

    public const ITEM_EMISSAO_1 = 'faturamento.operacional.item.emissao.1';
    public const ITEM_EMISSAO_2 = 'faturamento.operacional.item.emissao.2';
    public const ITEM_CONSUMO_1 = 'faturamento.operacional.item.consumo.1';
    public const ITEM_CONSUMO_2 = 'faturamento.operacional.item.consumo.2';

    public const OPERACAO_EMISSAO_1 = 'faturamento.operacional.operacao.emissao.1';
    public const OPERACAO_CONSUMO_1 = 'faturamento.operacional.operacao.consumo.1';

    public static function uuid(string $seed): string
    {
        return ComercialSeedHelper::uuid($seed);
    }

    public static function lancamentoEmissaoSeed(int $index): string
    {
        return "faturamento.operacional.lancamento.emissao.{$index}";
    }

    public static function lancamentoConsumoSeed(int $index): string
    {
        return "faturamento.operacional.lancamento.consumo.{$index}";
    }

    public static function itemEmissaoSeed(int $index): string
    {
        return "faturamento.operacional.item.emissao.{$index}";
    }

    public static function itemConsumoSeed(int $index): string
    {
        return "faturamento.operacional.item.consumo.{$index}";
    }

    public static function operacaoEmissaoSeed(int $index): string
    {
        return "faturamento.operacional.operacao.emissao.{$index}";
    }

    public static function operacaoConsumoSeed(int $index): string
    {
        return "faturamento.operacional.operacao.consumo.{$index}";
    }
}
