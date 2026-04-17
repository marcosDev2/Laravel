<?php

namespace App\Actions\Lancamento\Validators;

use App\Enums\LancamentoStatus;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ValidarCancelamentoLancamentoPadraoAction
{
    public function execute(object $lancamento): void
    {
        if ($lancamento->lancamento_status === LancamentoStatus::CANCELADO->value) {
            throw new HttpException(422, 'Lancamento ja cancelado.');
        }

        if ((bool) $lancamento->conferido) {
            throw new HttpException(422, 'Lancamento ja conferido.');
        }

        if ($lancamento->lancamento_status !== LancamentoStatus::LANCADO->value) {
            throw new HttpException(422, 'Status atual nao permite cancelamento.');
        }
    }
}
