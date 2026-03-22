<?php

namespace App\Http\Requests\Comercial\Pipeline;

use App\Models\Comercial\TabelaDeApoio\MotivoReprovacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpsertPipelineParecerAltaDirecaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parecer' => ['required', 'string', Rule::in(['APROVADO', 'REPROVADO', 'ALTERAR'])],
            'motivo_alterar' => [
                'nullable',
                'string',
                Rule::in(['ALTERACAO_PRODUTO', 'ALTERACAO_DOCUMENTACAO', 'ALTERACAO_ANALISE']),
            ],
            'observacoes' => ['nullable', 'string'],
            'motivo_reprovacao_uuid' => [
                'nullable',
                'uuid',
                Rule::exists(MotivoReprovacao::class, 'uuid')->where(
                    fn ($query) => $query->where('ativo', true)
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'parecer.required' => 'O parecer da alta direcao e obrigatorio.',
            'parecer.string' => 'O parecer da alta direcao deve ser um texto valido.',
            'parecer.in' => 'O parecer da alta direcao deve ser APROVADO, REPROVADO ou ALTERAR.',
            'motivo_alterar.string' => 'O motivo_alterar deve ser um texto valido.',
            'motivo_alterar.in' => 'O motivo_alterar deve ser ALTERACAO_PRODUTO, ALTERACAO_DOCUMENTACAO ou ALTERACAO_ANALISE.',
            'observacoes.string' => 'As observacoes devem ser um texto valido.',
            'motivo_reprovacao_uuid.uuid' => 'O motivo de reprovacao deve ser um UUID valido.',
            'motivo_reprovacao_uuid.exists' => 'O motivo de reprovacao informado nao existe ou esta inativo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'parecer' => trim((string) $this->input('parecer', '')),
            'motivo_alterar' => $this->normalizeNullableString('motivo_alterar'),
            'observacoes' => $this->normalizeNullableString('observacoes'),
            'motivo_reprovacao_uuid' => $this->normalizeNullableString('motivo_reprovacao_uuid'),
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateDecisionPayload($validator);
        });
    }

    private function validateDecisionPayload(Validator $validator): void
    {
        $parecer = $this->input('parecer');
        $motivoAlterar = $this->input('motivo_alterar');
        $motivoReprovacaoUuid = $this->input('motivo_reprovacao_uuid');

        if ($parecer === 'ALTERAR' && $motivoAlterar === null) {
            $validator->errors()->add(
                'motivo_alterar',
                'O motivo_alterar e obrigatorio quando o parecer for ALTERAR.'
            );
        }

        if ($parecer !== 'ALTERAR' && $motivoAlterar !== null) {
            $validator->errors()->add(
                'motivo_alterar',
                'motivo_alterar so pode ser informado quando o parecer for ALTERAR.'
            );
        }

        if ($parecer === 'REPROVADO' && $motivoReprovacaoUuid === null) {
            $validator->errors()->add(
                'motivo_reprovacao_uuid',
                'O motivo_reprovacao_uuid e obrigatorio quando o parecer for REPROVADO.'
            );
        }

        if ($parecer !== 'REPROVADO' && $motivoReprovacaoUuid !== null) {
            $validator->errors()->add(
                'motivo_reprovacao_uuid',
                'motivo_reprovacao_uuid so pode ser informado quando o parecer for REPROVADO.'
            );
        }
    }

    private function normalizeNullableString(string $field): ?string
    {
        $value = trim((string) $this->input($field, ''));

        return $value === '' ? null : $value;
    }
}
