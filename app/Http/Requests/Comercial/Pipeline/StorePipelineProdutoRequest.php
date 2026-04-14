<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class StorePipelineProdutoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'produto_servicos_uuid' => ['required', 'uuid'],
            'tipo_faturamento_uuid' => ['required', 'uuid'],
            'taxa' => ['required', 'numeric', 'between:0,100'],
            'taxa_pagamento_agencia' => ['required', 'numeric', 'between:0,100']
        ];
    }

    public function messages(): array
    {
        return [
            'produto_servicos_uuid.required' => 'O produto/servico e obrigatorio.',
            'produto_servicos_uuid.uuid' => 'O produto/servico deve ser informado com um UUID valido.',
            'tipo_faturamento_uuid.required' => 'O tipo de faturamento e obrigatorio.',
            'tipo_faturamento_uuid.uuid' => 'O tipo de faturamento deve ser informado com um UUID valido.',
            'taxa.required' => 'A taxa do produto e obrigatoria.',
            'taxa.numeric' => 'A taxa do produto deve ser numerica.',
            'taxa.between' => 'A taxa do produto deve estar entre 0 e 100.',
            'taxa_pagamento_agencia.required' => 'A taxa de pagamento da agencia e obrigatoria.',
            'taxa_pagamento_agencia.numeric' => 'A taxa de pagamento da agencia deve ser numerica.',
            'taxa_pagamento_agencia.between' => 'A taxa de pagamento da agencia deve estar entre 0 e 100.',
        ];
    }
}
