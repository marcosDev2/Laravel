<?php

namespace Database\Seeders\Faturamento;

use Database\Seeders\Comercial\ComercialSeedHelper;

class FaturaTransportadoraPostoSeedHelper
{
    public const REFERENCIA_DATA = '2026-04-23';

    public const PESSOA_TRANSPORTADORA = 'faturamento.transportadora_posto.pessoa.transportadora';
    public const EMPRESA_TRANSPORTADORA = 'faturamento.transportadora_posto.empresa.transportadora';
    public const PESSOA_POSTO = 'faturamento.transportadora_posto.pessoa.posto';
    public const EMPRESA_POSTO = 'faturamento.transportadora_posto.empresa.posto';
    public const POSTO = 'faturamento.transportadora_posto.posto';
    public const TRANSPORTADORA = 'faturamento.transportadora_posto.transportadora';

    public const PARAMETRO_TRANSPORTADORA = 'faturamento.transportadora_posto.parametro.transportadora';
    public const PARAMETRO_POSTO = 'faturamento.transportadora_posto.parametro.posto';

    public static function uuid(string $seed): string
    {
        return ComercialSeedHelper::uuid($seed);
    }

    public static function lancamentoTransportadoraSeed(int $index): string
    {
        return "faturamento.transportadora_posto.lancamento.transportadora.{$index}";
    }

    public static function lancamentoPostoSeed(int $index): string
    {
        return "faturamento.transportadora_posto.lancamento.posto.{$index}";
    }

    public static function itemTransportadoraSeed(int $index): string
    {
        return "faturamento.transportadora_posto.item.transportadora.{$index}";
    }

    public static function itemPostoSeed(int $index): string
    {
        return "faturamento.transportadora_posto.item.posto.{$index}";
    }

    public static function operacaoTransportadoraSeed(int $index): string
    {
        return "faturamento.transportadora_posto.operacao.transportadora.{$index}";
    }

    public static function operacaoPostoSeed(int $index): string
    {
        return "faturamento.transportadora_posto.operacao.posto.{$index}";
    }
}
