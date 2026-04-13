<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\TipoFaturamento;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTipoFaturamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'ativo' => ['sometimes', 'boolean'],
            'origem' => ['required', 'array', 'min:1', 'max:2'],
            'origem.*' => ['required', 'array'],
            'origem.*.nome_origem' => ['required', 'string', Rule::in(['EMISSAO', 'CONSUMO'])],
            'origem.*.documentos_uuid' => ['required', 'array', 'min:1'],
            'origem.*.documentos_uuid.*' => [
                'required',
                'uuid',
                Rule::exists('tipo_documento', 'uuid'),
            ],
            'dias' => ['required', 'array', 'min:1'],
            'dias.*.dia' => ['required', 'integer', 'between:1,7', 'distinct'],
            'dias.*.plano_pagamento_uuid' => [
                'required',
                'uuid',
                Rule::exists('plano_pagamento', 'uuid')
                    ->where(fn ($query) => $query->where('ativo', true)->whereNull('deleted_at')),
            ],
            'dias.*.execucao_dias' => ['required', 'array', 'min:1'],
            'dias.*.execucao_dias.*' => ['required', 'integer', 'between:1,7', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do tipo de faturamento e obrigatorio.',
            'nome.string' => 'O nome do tipo de faturamento deve ser um texto valido.',
            'nome.max' => 'O nome do tipo de faturamento nao pode ter mais de 255 caracteres.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
            'origem.required' => 'A origem do tipo de faturamento e obrigatoria.',
            'origem.array' => 'A origem do tipo de faturamento deve ser informada em uma lista.',
            'origem.min' => 'Informe ao menos uma origem para o tipo de faturamento.',
            'origem.max' => 'Nao e permitido informar mais de duas origens.',
            'origem.*.array' => 'Cada origem deve ser informada como um objeto valido.',
            'origem.*.nome_origem.required' => 'O nome_origem e obrigatorio.',
            'origem.*.nome_origem.string' => 'O nome_origem deve ser um texto valido.',
            'origem.*.nome_origem.in' => 'O nome_origem deve ser EMISSAO ou CONSUMO.',
            'origem.*.documentos_uuid.required' => 'Os documentos da origem sao obrigatorios.',
            'origem.*.documentos_uuid.array' => 'Os documentos da origem devem ser informados em uma lista.',
            'origem.*.documentos_uuid.min' => 'Informe ao menos um tipo de documento para cada origem.',
            'origem.*.documentos_uuid.*.required' => 'Cada tipo de documento deve ser informado.',
            'origem.*.documentos_uuid.*.uuid' => 'Cada tipo de documento deve ser informado com um UUID valido.',
            'origem.*.documentos_uuid.*.exists' => 'O tipo de documento informado nao existe.',
            'dias.required' => 'Os dias do tipo de faturamento sao obrigatorios.',
            'dias.array' => 'Os dias do tipo de faturamento devem ser informados em uma lista.',
            'dias.min' => 'Informe ao menos um dia de faturamento.',
            'dias.*.dia.required' => 'O campo dia e obrigatorio.',
            'dias.*.dia.integer' => 'O campo dia deve ser um numero inteiro.',
            'dias.*.dia.between' => 'O campo dia deve estar entre 1 e 7.',
            'dias.*.dia.distinct' => 'Nao e permitido repetir o mesmo dia de faturamento.',
            'dias.*.plano_pagamento_uuid.required' => 'O plano de pagamento e obrigatorio para cada dia de faturamento.',
            'dias.*.plano_pagamento_uuid.uuid' => 'O plano de pagamento deve ser informado com um UUID valido.',
            'dias.*.plano_pagamento_uuid.exists' => 'O plano de pagamento informado nao existe ou esta inativo.',
            'dias.*.execucao_dias.required' => 'Os dias de execucao sao obrigatorios para cada dia de faturamento.',
            'dias.*.execucao_dias.array' => 'Os dias de execucao devem ser informados em uma lista.',
            'dias.*.execucao_dias.min' => 'Informe ao menos um dia de execucao para cada dia de faturamento.',
            'dias.*.execucao_dias.*.required' => 'Cada dia de execucao deve ser informado.',
            'dias.*.execucao_dias.*.integer' => 'Cada dia de execucao deve ser um numero inteiro.',
            'dias.*.execucao_dias.*.between' => 'Cada dia de execucao deve estar entre 1 e 7.',
            'dias.*.execucao_dias.*.distinct' => 'Nao e permitido repetir o mesmo dia de execucao.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [
            'nome' => trim((string) $this->input('nome', '')),
        ];

        $origem = $this->input('origem');
        if (is_array($origem)) {
            $payload['origem'] = array_map(function ($origemPayload) {
                if (!is_array($origemPayload)) {
                    return $origemPayload;
                }

                $documentos = $origemPayload['documentos_uuid'] ?? [];

                return [
                    'nome_origem' => strtoupper(trim((string) ($origemPayload['nome_origem'] ?? ''))),
                    'documentos_uuid' => is_array($documentos)
                        ? array_map(fn ($uuid) => trim((string) $uuid), $documentos)
                        : $documentos,
                ];
            }, $origem);
        }

        $dias = $this->input('dias');
        if (is_array($dias)) {
            $payload['dias'] = array_map(function ($diaPayload) {
                if (!is_array($diaPayload)) {
                    return $diaPayload;
                }

                $execucaoDias = $diaPayload['execucao_dias'] ?? [];

                return [
                    'dia' => $diaPayload['dia'] ?? null,
                    'plano_pagamento_uuid' => trim((string) ($diaPayload['plano_pagamento_uuid'] ?? '')),
                    'execucao_dias' => is_array($execucaoDias)
                        ? array_map(static fn ($dia) => is_numeric($dia) ? (int) $dia : $dia, $execucaoDias)
                        : $execucaoDias,
                ];
            }, $dias);
        }

        $this->merge($payload);
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateOrigemRules($validator);
            $this->validateDiasRules($validator);
        });
    }

    private function validateOrigemRules(Validator $validator): void
    {
        $origensPayload = $this->input('origem', []);

        if (!is_array($origensPayload) || $origensPayload === []) {
            return;
        }

        $origensMap = [];
        $documentosMap = [];

        foreach ($origensPayload as $origemIndex => $origemPayload) {
            if (!is_array($origemPayload)) {
                continue;
            }

            $nomeOrigem = $origemPayload['nome_origem'] ?? null;
            if (is_string($nomeOrigem) && $nomeOrigem !== '') {
                if (array_key_exists($nomeOrigem, $origensMap)) {
                    $validator->errors()->add(
                        "origem.{$origemIndex}.nome_origem",
                        'Nao e permitido repetir a mesma origem.'
                    );
                }

                $origensMap[$nomeOrigem] = true;
            }

            $documentosDaOrigem = [];
            $documentosUuid = $origemPayload['documentos_uuid'] ?? [];
            if (!is_array($documentosUuid)) {
                continue;
            }

            foreach ($documentosUuid as $documentoUuid) {
                if (!is_string($documentoUuid) || trim($documentoUuid) === '') {
                    continue;
                }

                $documentoUuid = trim($documentoUuid);

                if (array_key_exists($documentoUuid, $documentosDaOrigem)) {
                    $validator->errors()->add(
                        "origem.{$origemIndex}.documentos_uuid",
                        'Nao e permitido repetir o mesmo tipo de documento na mesma origem.'
                    );

                    continue;
                }

                if (array_key_exists($documentoUuid, $documentosMap)) {
                    $validator->errors()->add(
                        "origem.{$origemIndex}.documentos_uuid",
                        'O mesmo tipo de documento nao pode ser vinculado a mais de uma origem.'
                    );

                    continue;
                }

                $documentosDaOrigem[$documentoUuid] = true;
                $documentosMap[$documentoUuid] = true;
            }
        }
    }

    private function validateDiasRules(Validator $validator): void
    {
        $diasPayload = $this->input('dias', []);

        if (!is_array($diasPayload) || $diasPayload === []) {
            return;
        }

        $diasMap = [];
        $execucaoDiasMap = [];

        foreach ($diasPayload as $diaIndex => $diaPayload) {
            if (!is_array($diaPayload)) {
                continue;
            }

            $dia = $diaPayload['dia'] ?? null;
            if (is_numeric($dia)) {
                $dia = (int) $dia;

                if (array_key_exists($dia, $diasMap)) {
                    $validator->errors()->add(
                        "dias.{$diaIndex}.dia",
                        'Nao e permitido repetir o mesmo dia de faturamento.'
                    );
                }

                $diasMap[$dia] = true;
            }

            $execucaoDiasDoPai = [];
            foreach ($diaPayload['execucao_dias'] ?? [] as $execucaoDia) {
                if (!is_numeric($execucaoDia)) {
                    continue;
                }

                $execucaoDia = (int) $execucaoDia;

                if (array_key_exists($execucaoDia, $execucaoDiasDoPai)) {
                    $validator->errors()->add(
                        "dias.{$diaIndex}.execucao_dias",
                        'Nao e permitido repetir o mesmo dia de execucao.'
                    );

                    continue;
                }

                if (array_key_exists($execucaoDia, $execucaoDiasMap)) {
                    $validator->errors()->add(
                        "dias.{$diaIndex}.execucao_dias",
                        'Os dias de execucao nao podem se repetir entre dias de faturamento.'
                    );

                    continue;
                }

                $execucaoDiasDoPai[$execucaoDia] = true;
                $execucaoDiasMap[$execucaoDia] = true;
            }
        }

        $execucaoDias = array_keys($execucaoDiasMap);
        sort($execucaoDias);

        if ($execucaoDiasMap !== [] && $execucaoDias !== range(1, 7)) {
            $validator->errors()->add(
                'dias',
                'Os dias de execucao devem cobrir exatamente os dias da semana de 1 a 7.'
            );
        }
    }
}
