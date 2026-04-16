<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\PipelineSlaFunil;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePipelineSlaFunilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'funil' => ['prohibited'],
            'dias' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'funil.prohibited' => 'O funil nao pode ser alterado apos a criacao do SLA.',
            'dias.required' => 'A quantidade de dias do SLA e obrigatoria.',
            'dias.integer' => 'A quantidade de dias do SLA deve ser um numero inteiro.',
            'dias.min' => 'A quantidade de dias do SLA deve ser maior que zero.',
        ];
    }
}
