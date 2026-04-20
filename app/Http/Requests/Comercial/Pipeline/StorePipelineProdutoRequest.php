<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class StorePipelineProdutoRequest extends FormRequest
{
    private ?bool $pipelinePessoaTransportadora = null;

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
            'taxa_pagamento_agencia' => ['nullable', 'numeric', 'between:0,100']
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
            'taxa_pagamento_agencia.numeric' => 'A taxa de pagamento da agencia deve ser numerica.',
            'taxa_pagamento_agencia.between' => 'A taxa de pagamento da agencia deve estar entre 0 e 100.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (
                $this->pipelinePessoaIsTransportadora()
                && $this->filled('taxa')
                && !$this->filled('taxa_pagamento_agencia')
            ) {
                $validator->errors()->add(
                    'taxa_pagamento_agencia',
                    'A taxa de pagamento da agencia e obrigatoria para pipelines de transportadora.'
                );
            }
        });
    }

    private function pipelinePessoaIsTransportadora(): bool
    {
        if ($this->pipelinePessoaTransportadora !== null) {
            return $this->pipelinePessoaTransportadora;
        }

        $pipelineUuid = (string) $this->route('uuid');

        if ($pipelineUuid === '') {
            return $this->pipelinePessoaTransportadora = false;
        }

        return $this->pipelinePessoaTransportadora = (bool) DB::table('comercial.pipeline')
            ->join('crm.pessoa', 'crm.pessoa.uuid', '=', 'comercial.pipeline.pessoa_uuid')
            ->where('comercial.pipeline.uuid', $pipelineUuid)
            ->value('crm.pessoa.transportadora');
    }
}
