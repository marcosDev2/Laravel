<?php

namespace App\Enums;

enum FaturaStatus: string
{
    case ABERTA = 'A';
    case PAGA = 'P';
    // case CANCELADA = 'C';

    public function label(): string
    {
        return match ($this) {
            self::ABERTA => 'Aberta',
            self::PAGA => 'Paga',
        // self::CANCELADA => 'Cancelada',
        };
    }
}
