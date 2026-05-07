<?php

namespace App\Enums;

enum OrigemParametroAppConsumo: string
{
    case DEFAULT = 'default';
    case MANUAL = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::DEFAULT => 'Default',
            self::MANUAL => 'Manual',
        };
    }
}
