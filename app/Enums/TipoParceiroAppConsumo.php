<?php

namespace App\Enums;

enum TipoParceiroAppConsumo: string
{
    case MOTORISTA = 'motorista';
    case FROTISTA = 'frotista';
    case POSTO = 'posto';

    public function label(): string
    {
        return match ($this) {
            self::MOTORISTA => 'Motorista',
            self::FROTISTA => 'Frotista',
            self::POSTO => 'Posto',
        };
    }
}
