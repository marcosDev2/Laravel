<?php

namespace App\Rules\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ColunaBooleanaPessoaExiste implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || !GrupoEmpresarialTipoPessoaPermitido::isPessoaBooleanColumn($value)) {
            $fail('A coluna de validacao informada nao existe ou nao e booleana em crm.pessoa.');
        }
    }
}
