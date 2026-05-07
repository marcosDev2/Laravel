<?php

namespace App\Enums;

enum TipoPagamentoConsumo: string
{
    case PIX = 'pix';
    case DEPOSITO_CONTA = 'deposito_conta';

    public function label(): string
    {
        return match ($this) {
            self::PIX => 'PIX',
            self::DEPOSITO_CONTA => 'Depósito em conta',
        };
    }
}
