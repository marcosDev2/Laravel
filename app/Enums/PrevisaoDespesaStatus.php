<?php

namespace App\Enums;

enum PrevisaoDespesaStatus: string
{
    case ATIVA = 'A';
    case CONCLUIDA = 'C';

    public function label(): string
    {
        return match ($this) {
            self::ATIVA => 'Ativa',
            self::CONCLUIDA => 'Concluída',
        };
    }
}
