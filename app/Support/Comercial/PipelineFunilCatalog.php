<?php

namespace App\Support\Comercial;

final class PipelineFunilCatalog
{
    private const FUNIS = [
        1 => 'Prospeccao',
        2 => 'Proposta',
        3 => 'Documentacao',
        4 => 'Analise de Credito',
        5 => 'Contrato',
        6 => 'Ativacao',
        7 => 'Treinamento',
        8 => 'Pos Venda',
    ];

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return self::FUNIS;
    }

    public static function titulo(int $funil): string
    {
        return self::FUNIS[$funil] ?? 'Desconhecido';
    }
}
