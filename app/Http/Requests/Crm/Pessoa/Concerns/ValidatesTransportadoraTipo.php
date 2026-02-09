<?php

namespace App\Http\Requests\Crm\Pessoa\Concerns;

use Illuminate\Validation\Validator;

trait ValidatesTransportadoraTipo
{
    protected function validateTransportadoraTipo(Validator $validator): void
    {
        $payload = $this->input('pessoa_transportadora');

        if (!is_array($payload)) {
            return;
        }

        $flagMap = [
            'tipo_validacao_link' => 'validacao_link',
            'tipo_validacao_telefone' => 'validacao_telefone',
            'tipo_validacao_email' => 'validacao_email',
        ];

        foreach ($flagMap as $flag => $valueField) {
            $isActive = $this->castToBool($payload[$flag] ?? false);

            if (!$isActive) {
                $validator->errors()->add(
                    "pessoa_transportadora.{$flag}",
                    'Marque este tipo de validação para a transportadora.'
                );
            }

            $value = $payload[$valueField] ?? null;
            $value = is_string($value) ? trim($value) : $value;

            if ($value === null || $value === '') {
                $validator->errors()->add(
                    "pessoa_transportadora.{$valueField}",
                    'Informe o valor para o tipo de validação.'
                );
            }
        }
    }

    private function castToBool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
