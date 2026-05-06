<?php

namespace App\Services\Protocolo;

use App\Models\Protocolo\Protocolo;

class ProtocoloStatusTransitionService
{
    public function assertCanCancelFromPosto(Protocolo $protocol): void
    {
        if ($protocol->isCancelado()) {
            abort(409, 'Protocolo ja cancelado.');
        }

        if (! $protocol->isCancelavelPeloPosto()) {
            abort(409, 'Somente protocolos em aberto ou enviados podem ser cancelados.');
        }
    }

    public function attributesForStatus(string $status, ?Protocolo $protocol = null, array $data = []): array
    {
        $attributes = ['status' => $status];
        $now = now();
        $timestampColumn = Protocolo::timestampColumnForStatus($status);

        if ($timestampColumn !== null) {
            $attributes[$timestampColumn] = $data[$timestampColumn]
                ?? $protocol?->{$timestampColumn}
                ?? $now;
        }

        return match ($status) {
            Protocolo::STATUS_RECEPCIONADO => $attributes,
            Protocolo::STATUS_PRE_TRIAGEM => $attributes,
            Protocolo::STATUS_TRIAGEM => $attributes,
            Protocolo::STATUS_PRE_EXPEDICAO, Protocolo::STATUS_EXPEDICAO => $attributes,
            Protocolo::STATUS_CHEGOU => $attributes,
            Protocolo::STATUS_FINALIZADO => $attributes,
            Protocolo::STATUS_CANCELADO => $attributes,
            default => $attributes,
        };
    }
}
