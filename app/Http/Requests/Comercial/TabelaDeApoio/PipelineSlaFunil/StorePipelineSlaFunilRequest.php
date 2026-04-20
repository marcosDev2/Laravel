<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\PipelineSlaFunil;

use Illuminate\Foundation\Http\FormRequest;

class StorePipelineSlaFunilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'funil' => ['required', 'integer', 'between:1,8'],
            'dias' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'funil.required' => 'O funil e obrigatorio para configurar o SLA.',
            'funil.integer' => 'O funil deve ser um numero inteiro.',
            'funil.between' => 'O funil deve estar entre 1 e 8.',
            'dias.required' => 'A quantidade de dias do SLA e obrigatoria.',
            'dias.integer' => 'A quantidade de dias do SLA deve ser um numero inteiro.',
            'dias.min' => 'A quantidade de dias do SLA deve ser maior que zero.',
        ];
    }
}
