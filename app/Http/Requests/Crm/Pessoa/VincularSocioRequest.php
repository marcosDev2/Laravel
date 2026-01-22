<?php

namespace App\Http\Requests\Crm\Pessoa;

use Illuminate\Foundation\Http\FormRequest;

class VincularSocioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuid' => ['required', 'exists:pessoa,uuid'],
            'qualificacao_socio_uuid' => ['nullable', 'exists:pessoa.qualificacao_socio,uuid'],
            'cota' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_uuid.required' => 'A pessoa é obrigatória.',
            'pessoa_uuid.exists' => 'Pessoa não encontrada.',
            'qualificacao_socio_uuid.exists' => 'Qualificação de sócio não encontrada.',
            'cota.numeric' => 'A cota deve ser um número.',
            'cota.min' => 'A cota não pode ser negativa.',
            'cota.max' => 'A cota não pode ser maior que 100%.',
        ];
    }
}
