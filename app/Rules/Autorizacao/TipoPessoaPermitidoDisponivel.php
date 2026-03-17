<?php

namespace App\Rules\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TipoPessoaPermitidoDisponivel implements ValidationRule
{
    public function __construct(
        private readonly ?string $grupoUuid = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || GrupoEmpresarialTipoPessoaPermitido::findAvailableByUuid($value, $this->grupoUuid) === null) {
            $fail('O tipo permitido informado nao existe ou esta inativo.');
        }
    }
}
