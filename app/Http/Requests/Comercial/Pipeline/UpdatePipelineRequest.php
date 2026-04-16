<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePipelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'analise_financeira' => ['sometimes', 'nullable', 'string'],
            'parecer_juridico' => ['sometimes', 'nullable', 'string'],
            'analise_risco' => ['sometimes', 'nullable', 'string'],
            'analise_contabil' => ['sometimes', 'nullable', 'string'],
            'limite_desejado' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'parecer_analise' => ['sometimes', 'nullable', 'in:APROVADO,REPROVADO'],
            'observacoes_finais' => ['sometimes', 'nullable', 'string'],
            'referencias_comerciais' => ['sometimes', 'array'],
            'referencias_comerciais.*.empresa' => ['nullable', 'string', 'max:255'],
            'referencias_comerciais.*.nome' => ['nullable', 'string', 'max:255'],
            'referencias_comerciais.*.telefone' => ['nullable', 'string', 'max:50'],
            'referencias_comerciais.*.funcao' => ['nullable', 'string', 'max:255'],
            'parecer_alta_direcao' => ['prohibited'],
            'anexos_analise_financeira' => ['sometimes', 'array'],
            'anexos_analise_financeira.*' => ['file'],
            'anexos_parecer_juridico' => ['sometimes', 'array'],
            'anexos_parecer_juridico.*' => ['file'],
            'anexos_analise_risco' => ['sometimes', 'array'],
            'anexos_analise_risco.*' => ['file'],
            'anexos_analise_contabil' => ['sometimes', 'array'],
            'anexos_analise_contabil.*' => ['file'],
        ];
    }

    public function messages(): array
    {
        return [
            'analise_financeira.string' => 'A analise financeira deve ser um texto valido.',
            'parecer_juridico.string' => 'O parecer juridico deve ser um texto valido.',
            'analise_risco.string' => 'A analise de risco deve ser um texto valido.',
            'analise_contabil.string' => 'A analise contabil deve ser um texto valido.',
            'limite_desejado.numeric' => 'O limite desejado deve ser um numero valido.',
            'limite_desejado.min' => 'O limite desejado nao pode ser negativo.',
            'parecer_analise.in' => 'O parecer da analise deve ser APROVADO ou REPROVADO.',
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
            'parecer_alta_direcao.prohibited' => 'Use a rota de parecer da alta direcao para informar a decisao do funil 4.',
            'anexos_analise_financeira.array' => 'Os anexos da analise financeira devem ser informados em uma lista.',
            'anexos_analise_financeira.*.file' => 'Cada anexo da analise financeira deve ser um arquivo valido.',
            'anexos_parecer_juridico.array' => 'Os anexos do parecer juridico devem ser informados em uma lista.',
            'anexos_parecer_juridico.*.file' => 'Cada anexo do parecer juridico deve ser um arquivo valido.',
            'anexos_analise_risco.array' => 'Os anexos da analise de risco devem ser informados em uma lista.',
            'anexos_analise_risco.*.file' => 'Cada anexo da analise de risco deve ser um arquivo valido.',
            'anexos_analise_contabil.array' => 'Os anexos da analise contabil devem ser informados em uma lista.',
            'anexos_analise_contabil.*.file' => 'Cada anexo da analise contabil deve ser um arquivo valido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->decodedJsonPayload());
    }

    private function decodedJsonPayload(): array
    {
        $decoded = [];

        foreach (['referencias_comerciais'] as $field) {
            $value = $this->input($field);

            if (!is_string($value)) {
                continue;
            }

            $trimmed = trim($value);
            if ($trimmed === '') {
                $decoded[$field] = [];
                continue;
            }

            $json = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $decoded[$field] = $json;
            }
        }

        foreach ([
            'analise_financeira',
            'parecer_juridico',
            'analise_risco',
            'analise_contabil',
            'parecer_analise',
            'observacoes_finais',
        ] as $field) {
            if ($this->has($field)) {
                $decoded[$field] = $this->normalizeNullableText($field);
            }
        }

        return $decoded;
    }

    private function normalizeNullableText(string $field): ?string
    {
        $value = trim((string) $this->input($field, ''));

        return $value === '' ? null : $value;
    }
}
