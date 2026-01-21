<?php

namespace App\Enums;

enum HistoricoTipo: int
{
    case ENTRADA = 0;
    case SAIDA = 1;
    case TESTE = 2;

    public function label(): string
    {
        return match ($this) {
            self::ENTRADA => 'Entrada',
            self::SAIDA => 'Saída',
            self::TESTE => 'Teste',
        };
    }
}
