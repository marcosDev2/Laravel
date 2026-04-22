<?php

namespace App\Actions\Comercial\Pipeline\Concerns;

use App\Models\Comercial\Pipeline\Pipeline;
use DomainException;

trait ValidatesPipelineContratoParticipantesEditable
{
    protected function assertCanEditContratoParticipantes(Pipeline $pipeline): void
    {
        if (! (bool) $pipeline->ativo) {
            throw new DomainException('Os participantes do contrato so podem ser gerenciados para pipeline ativa.');
        }

        if ((int) $pipeline->funil !== 5) {
            throw new DomainException('Os participantes do contrato so podem ser gerenciados quando a pipeline estiver no funil 5.');
        }

        if (
            $pipeline->contrato !== null
            && in_array($pipeline->contrato->status, ['sent', 'delivered', 'completed'], true)
        ) {
            throw new DomainException('Os participantes do contrato nao podem ser alterados enquanto o contrato estiver em andamento ou concluido.');
        }
    }
}
