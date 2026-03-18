<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePipelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'produtos' => ['sometimes', 'array', 'min:1'],
            'produtos.*.uuid' => ['sometimes', 'uuid'],
            'produtos.*.produto_servicos_uuid' => ['required_with:produtos', 'uuid'],
            'produtos.*.detalhe' => ['required_with:produtos', 'array'],
            'produtos.*.detalhe.uuid' => ['sometimes', 'uuid'],
            'produtos.*.detalhe.plano_pagamento_uuid' => ['required_with:produtos', 'uuid'],
            'produtos.*.detalhe.tipo_faturamento_uuid' => ['required_with:produtos', 'uuid'],
            'produtos.*.detalhe.taxa' => ['required_with:produtos', 'numeric', 'between:0,100'],
            'analise_financeira' => ['sometimes', 'nullable', 'string'],
            'parecer_juridico' => ['sometimes', 'nullable', 'string'],
            'analise_risco' => ['sometimes', 'nullable', 'string'],
            'observacoes_finais' => ['sometimes', 'nullable', 'string'],
            'referencias_comerciais' => ['sometimes', 'array'],
            'referencias_comerciais.*.empresa' => ['nullable', 'string', 'max:255'],
            'referencias_comerciais.*.nome' => ['nullable', 'string', 'max:255'],
            'referencias_comerciais.*.telefone' => ['nullable', 'string', 'max:50'],
            'referencias_comerciais.*.funcao' => ['nullable', 'string', 'max:255'],
            'parecer_alta_direcao' => ['sometimes', 'array'],
            'parecer_alta_direcao.parecer' => ['required_with:parecer_alta_direcao', 'string', 'in:APROVADO,REPROVADO,ALTERAR'],
            'parecer_alta_direcao.motivo_alterar' => ['nullable', 'string', 'in:ALTERACAO_PRODUTO,ALTERACAO_DOCUMENTACAO,ALTERACAO_ANALISE'],
            'anexos_analise_financeira' => ['sometimes', 'array'],
            'anexos_analise_financeira.*' => ['file'],
            'anexos_parecer_juridico' => ['sometimes', 'array'],
            'anexos_parecer_juridico.*' => ['file'],
            'anexos_analise_risco' => ['sometimes', 'array'],
            'anexos_analise_risco.*' => ['file'],
        ];
    }

    public function messages(): array
    {
        return [
            'produtos.array' => 'Os produtos devem ser informados em uma lista.',
            'produtos.min' => 'Informe ao menos um produto.',
            'produtos.*.uuid.uuid' => 'O UUID do produto da pipeline deve ser valido.',
            'produtos.*.produto_servicos_uuid.required_with' => 'O produto/servico e obrigatorio.',
            'produtos.*.produto_servicos_uuid.uuid' => 'O produto/servico deve ser informado com um UUID valido.',
            'produtos.*.detalhe.required_with' => 'O detalhe do produto e obrigatorio.',
            'produtos.*.detalhe.array' => 'O detalhe do produto deve ser um objeto valido.',
            'produtos.*.detalhe.uuid.uuid' => 'O UUID do detalhe do produto deve ser valido.',
            'produtos.*.detalhe.plano_pagamento_uuid.required_with' => 'O plano de pagamento e obrigatorio.',
            'produtos.*.detalhe.plano_pagamento_uuid.uuid' => 'O plano de pagamento deve ser informado com um UUID valido.',
            'produtos.*.detalhe.tipo_faturamento_uuid.required_with' => 'O tipo de faturamento e obrigatorio.',
            'produtos.*.detalhe.tipo_faturamento_uuid.uuid' => 'O tipo de faturamento deve ser informado com um UUID valido.',
            'produtos.*.detalhe.taxa.required_with' => 'A taxa do produto e obrigatoria.',
            'produtos.*.detalhe.taxa.numeric' => 'A taxa do produto deve ser numerica.',
            'produtos.*.detalhe.taxa.between' => 'A taxa do produto deve estar entre 0 e 100.',
            'analise_financeira.string' => 'A analise financeira deve ser um texto valido.',
            'parecer_juridico.string' => 'O parecer juridico deve ser um texto valido.',
            'analise_risco.string' => 'A analise de risco deve ser um texto valido.',
            'observacoes_finais.string' => 'As observacoes finais devem ser um texto valido.',
            'referencias_comerciais.array' => 'As referencias comerciais devem ser informadas em uma lista.',
            'referencias_comerciais.*.empresa.string' => 'A empresa da referencia comercial deve ser um texto valido.',
            'referencias_comerciais.*.empresa.max' => 'A empresa da referencia comercial nao pode ter mais de 255 caracteres.',
            'referencias_comerciais.*.nome.string' => 'O nome da referencia comercial deve ser um texto valido.',
            'referencias_comerciais.*.nome.max' => 'O nome da referencia comercial nao pode ter mais de 255 caracteres.',
            'referencias_comerciais.*.telefone.string' => 'O telefone da referencia comercial deve ser um texto valido.',
            'referencias_comerciais.*.telefone.max' => 'O telefone da referencia comercial nao pode ter mais de 50 caracteres.',
            'referencias_comerciais.*.funcao.string' => 'A funcao da referencia comercial deve ser um texto valido.',
            'referencias_comerciais.*.funcao.max' => 'A funcao da referencia comercial nao pode ter mais de 255 caracteres.',
            'parecer_alta_direcao.array' => 'O parecer da alta direcao deve ser um objeto valido.',
            'parecer_alta_direcao.parecer.required_with' => 'O parecer da alta direcao e obrigatorio.',
            'parecer_alta_direcao.parecer.in' => 'O parecer da alta direcao deve ser APROVADO, REPROVADO ou ALTERAR.',
            'parecer_alta_direcao.motivo_alterar.in' => 'O motivo_alterar deve ser ALTERACAO_PRODUTO, ALTERACAO_DOCUMENTACAO ou ALTERACAO_ANALISE.',
            'anexos_analise_financeira.array' => 'Os anexos da analise financeira devem ser informados em uma lista.',
            'anexos_analise_financeira.*.file' => 'Cada anexo da analise financeira deve ser um arquivo valido.',
            'anexos_parecer_juridico.array' => 'Os anexos do parecer juridico devem ser informados em uma lista.',
            'anexos_parecer_juridico.*.file' => 'Cada anexo do parecer juridico deve ser um arquivo valido.',
            'anexos_analise_risco.array' => 'Os anexos da analise de risco devem ser informados em uma lista.',
            'anexos_analise_risco.*.file' => 'Cada anexo da analise de risco deve ser um arquivo valido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->decodedJsonPayload());
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateProdutosDistinct($validator);
            $this->validateParecerConsistency($validator);
        });
    }

    private function decodedJsonPayload(): array
    {
        $decoded = [];

        foreach (['produtos', 'referencias_comerciais', 'parecer_alta_direcao'] as $field) {
            $value = $this->input($field);

            if (!is_string($value)) {
                continue;
            }

            $trimmed = trim($value);
            if ($trimmed === '') {
                $decoded[$field] = $field === 'parecer_alta_direcao' ? null : [];
                continue;
            }

            $json = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $decoded[$field] = $json;
            }
        }

        foreach (['analise_financeira', 'parecer_juridico', 'analise_risco', 'observacoes_finais'] as $field) {
            if ($this->has($field)) {
                $decoded[$field] = $this->normalizeNullableText($field);
            }
        }

        return $decoded;
    }

    private function validateProdutosDistinct(Validator $validator): void
    {
        $produtos = $this->input('produtos', []);
        if (!is_array($produtos)) {
            return;
        }

        $seen = [];
        foreach ($produtos as $index => $produto) {
            if (!is_array($produto)) {
                continue;
            }

            if (empty($produto['detalhe'])) {
                $validator->errors()->add("produtos.{$index}.detalhe", 'O detalhe do produto e obrigatorio.');
            }

            $produtoServicoUuid = $produto['produto_servicos_uuid'] ?? null;
            if (!$produtoServicoUuid) {
                continue;
            }

            if (array_key_exists($produtoServicoUuid, $seen)) {
                $validator->errors()->add(
                    "produtos.{$index}.produto_servicos_uuid",
                    'Nao e permitido repetir o mesmo produto/servico na pipeline.'
                );
            }

            $seen[$produtoServicoUuid] = true;
        }
    }

    private function validateParecerConsistency(Validator $validator): void
    {
        $parecer = $this->input('parecer_alta_direcao', []);
        if (!is_array($parecer) || $parecer === []) {
            return;
        }

        if (($parecer['parecer'] ?? null) === 'ALTERAR' && empty($parecer['motivo_alterar'])) {
            $validator->errors()->add(
                'parecer_alta_direcao.motivo_alterar',
                'O motivo_alterar e obrigatorio quando o parecer for ALTERAR.'
            );
        }

        if (($parecer['parecer'] ?? null) !== 'ALTERAR' && !empty($parecer['motivo_alterar'])) {
            $validator->errors()->add(
                'parecer_alta_direcao.motivo_alterar',
                'motivo_alterar so pode ser informado quando o parecer for ALTERAR.'
            );
        }
    }

    private function normalizeNullableText(string $field): ?string
    {
        $value = trim((string) $this->input($field, ''));

        return $value === '' ? null : $value;
    }
}
