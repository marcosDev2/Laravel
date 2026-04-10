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
            'plano_pagamento_uuid' => ['required', 'uuid'],
            'tipo_faturamento_uuid' => ['required', 'uuid'],
            'taxa' => ['required', 'numeric', 'between:0,100'],
            'historico_uuid_lancamento' => ['required', 'uuid'],
            'categoria_financeira_uuid_lancamento' => ['required', 'uuid'],
            'centro_custo_uuid_lancamento' => ['required', 'uuid'],
            'conta_fluxo_uuid_lancamento' => ['required', 'uuid'],
            'historico_uuid_consumo' => ['required', 'uuid'],
            'categoria_financeira_uuid_consumo' => ['required', 'uuid'],
            'centro_custo_uuid_consumo' => ['required', 'uuid'],
            'conta_fluxo_uuid_consumo' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'produto_servicos_uuid.required' => 'O produto/servico e obrigatorio.',
            'produto_servicos_uuid.uuid' => 'O produto/servico deve ser informado com um UUID valido.',
            'plano_pagamento_uuid.required' => 'O plano de pagamento e obrigatorio.',
            'plano_pagamento_uuid.uuid' => 'O plano de pagamento deve ser informado com um UUID valido.',
            'tipo_faturamento_uuid.required' => 'O tipo de faturamento e obrigatorio.',
            'tipo_faturamento_uuid.uuid' => 'O tipo de faturamento deve ser informado com um UUID valido.',
            'taxa.required' => 'A taxa do produto e obrigatoria.',
            'taxa.numeric' => 'A taxa do produto deve ser numerica.',
            'taxa.between' => 'A taxa do produto deve estar entre 0 e 100.',
            'historico_uuid_lancamento.required' => 'O historico financeiro de lancamento e obrigatorio.',
            'historico_uuid_lancamento.uuid' => 'O historico financeiro de lancamento deve ser um UUID valido.',
            'categoria_financeira_uuid_lancamento.required' => 'A categoria financeira de lancamento e obrigatoria.',
            'categoria_financeira_uuid_lancamento.uuid' => 'A categoria financeira de lancamento deve ser um UUID valido.',
            'centro_custo_uuid_lancamento.required' => 'O centro de custo de lancamento e obrigatorio.',
            'centro_custo_uuid_lancamento.uuid' => 'O centro de custo de lancamento deve ser um UUID valido.',
            'conta_fluxo_uuid_lancamento.required' => 'A conta de fluxo de lancamento e obrigatoria.',
            'conta_fluxo_uuid_lancamento.uuid' => 'A conta de fluxo de lancamento deve ser um UUID valido.',
            'historico_uuid_consumo.required' => 'O historico financeiro de consumo e obrigatorio.',
            'historico_uuid_consumo.uuid' => 'O historico financeiro de consumo deve ser um UUID valido.',
            'categoria_financeira_uuid_consumo.required' => 'A categoria financeira de consumo e obrigatoria.',
            'categoria_financeira_uuid_consumo.uuid' => 'A categoria financeira de consumo deve ser um UUID valido.',
            'centro_custo_uuid_consumo.required' => 'O centro de custo de consumo e obrigatorio.',
            'centro_custo_uuid_consumo.uuid' => 'O centro de custo de consumo deve ser um UUID valido.',
            'conta_fluxo_uuid_consumo.required' => 'A conta de fluxo de consumo e obrigatoria.',
            'conta_fluxo_uuid_consumo.uuid' => 'A conta de fluxo de consumo deve ser um UUID valido.',
        ];
    }
}
