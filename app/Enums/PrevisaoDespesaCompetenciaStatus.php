<?php

namespace App\Enums;

enum PrevisaoDespesaCompetenciaStatus: string
{
    case PENDENTE = 'P';
    case EFETIVADA = 'E';

    public function label(): string
    {
        return match ($this) {
            self::PENDENTE => 'Pendente',
            self::EFETIVADA => 'Efetivada',
        };
    }
}
