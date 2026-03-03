<?php

namespace App\Enums;

enum LancamentoBeneficiarioStatus: string
{
    case DISPONIVEL = 'D';
    case UTILIZADO = 'U';
    case PARCIALMENTE_UTILIZADO = 'P';

    public function label(): string
    {
        return match ($this) {
            self::DISPONIVEL => 'Disponível',
            self::UTILIZADO => 'Utilizado',
            self::PARCIALMENTE_UTILIZADO => 'Parcialmente utilizado',
        };
    }
}
