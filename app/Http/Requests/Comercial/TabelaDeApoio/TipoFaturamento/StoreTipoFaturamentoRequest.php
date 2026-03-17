<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\TipoFaturamento;

use Illuminate\Foundation\Http\FormRequest;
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
            'origem' => ['required', 'string', 'in:EMISSAO,CONSUMO'],
            'ativo' => ['sometimes', 'boolean'],
            'dias' => ['required', 'array', 'min:1'],
            'dias.*.dia' => ['required', 'integer', 'between:1,7', 'distinct'],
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
            'origem.required' => 'A origem do tipo de faturamento e obrigatoria.',
            'origem.string' => 'A origem do tipo de faturamento deve ser um texto valido.',
            'origem.in' => 'A origem do tipo de faturamento deve ser EMISSAO ou CONSUMO.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
            'dias.required' => 'Os dias do tipo de faturamento sao obrigatorios.',
            'dias.array' => 'Os dias do tipo de faturamento devem ser informados em uma lista.',
            'dias.min' => 'Informe ao menos um dia de faturamento.',
            'dias.*.dia.required' => 'O campo dia e obrigatorio.',
            'dias.*.dia.integer' => 'O campo dia deve ser um numero inteiro.',
            'dias.*.dia.between' => 'O campo dia deve estar entre 1 e 7.',
            'dias.*.dia.distinct' => 'Nao e permitido repetir o mesmo dia de faturamento.',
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
        $this->merge([
            'nome' => trim((string) $this->input('nome', '')),
            'origem' => strtoupper(trim((string) $this->input('origem', ''))),
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateDiasRules($validator);
        });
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
