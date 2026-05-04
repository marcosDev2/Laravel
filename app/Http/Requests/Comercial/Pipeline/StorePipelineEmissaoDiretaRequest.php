<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePipelineEmissaoDiretaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuid' => ['required', 'uuid'],
            'nome_contato' => ['nullable', 'string', 'max:255'],
            'consultor_venda_uuid' => ['required', 'uuid'],
            'canal_origem_uuid' => ['required', 'uuid'],
            'propostas' => ['required', 'array', 'min:1'],
            'propostas.*.produto_servicos_uuid' => ['required', 'uuid'],
            'propostas.*.tipo_faturamento_uuid' => ['required', 'uuid'],
            'propostas.*.taxa' => ['required', 'numeric', 'between:0,100'],
            'propostas.*.taxa_pagamento_agencia' => ['nullable', 'numeric', 'between:0,100'],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_uuid.required' => 'A pessoa e obrigatoria.',
            'pessoa_uuid.uuid' => 'A pessoa deve ser informada com um UUID valido.',
            'nome_contato.string' => 'O nome do contato deve ser um texto valido.',
            'nome_contato.max' => 'O nome do contato nao pode ter mais de 255 caracteres.',
            'consultor_venda_uuid.required' => 'O consultor de venda e obrigatorio.',
            'consultor_venda_uuid.uuid' => 'O consultor de venda deve ser informado com um UUID valido.',
            'canal_origem_uuid.required' => 'O canal de origem e obrigatorio.',
            'canal_origem_uuid.uuid' => 'O canal de origem deve ser informado com um UUID valido.',
            'propostas.required' => 'As propostas sao obrigatorias.',
            'propostas.array' => 'As propostas devem ser informadas em uma lista.',
            'propostas.min' => 'Informe ao menos uma proposta.',
            'propostas.*.produto_servicos_uuid.required' => 'O produto/servico da proposta e obrigatorio.',
            'propostas.*.produto_servicos_uuid.uuid' => 'O produto/servico da proposta deve ser informado com um UUID valido.',
            'propostas.*.tipo_faturamento_uuid.required' => 'O tipo de faturamento da proposta e obrigatorio.',
            'propostas.*.tipo_faturamento_uuid.uuid' => 'O tipo de faturamento da proposta deve ser informado com um UUID valido.',
            'propostas.*.taxa.required' => 'A taxa da proposta e obrigatoria.',
            'propostas.*.taxa.numeric' => 'A taxa da proposta deve ser numerica.',
            'propostas.*.taxa.between' => 'A taxa da proposta deve estar entre 0 e 100.',
            'propostas.*.taxa_pagamento_agencia.numeric' => 'A taxa de pagamento da agencia deve ser numerica.',
            'propostas.*.taxa_pagamento_agencia.between' => 'A taxa de pagamento da agencia deve estar entre 0 e 100.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator): void {
            $produtoUuids = [];

            foreach ((array) $this->input('propostas', []) as $index => $proposta) {
                $produtoUuid = $proposta['produto_servicos_uuid'] ?? null;

                if (!$produtoUuid) {
                    continue;
                }

                if (isset($produtoUuids[$produtoUuid])) {
                    $validator->errors()->add(
                        "propostas.{$index}.produto_servicos_uuid",
                        'Nao e permitido repetir o mesmo produto/servico nas propostas.'
                    );
                }

                $produtoUuids[$produtoUuid] = true;
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome_contato' => trim((string) $this->input('nome_contato', '')),
        ]);
    }
}
