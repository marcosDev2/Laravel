<?php

namespace App\Rules\Crm;

use App\Models\Crm\Empresa;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ExistsEmpresaPessoaUuid implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $exists = Empresa::query()
            ->where('pessoa_uuid', trim($value))
            ->exists();

        if (! $exists) {
            $fail('A empresa informada não foi encontrada para o uuid_pessoa enviado.');
        }
    }
}
