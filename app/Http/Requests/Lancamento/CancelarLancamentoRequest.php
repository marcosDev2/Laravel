<?php

namespace App\Http\Requests\Lancamento;

use App\Models\Faturamento\TabelaDeApoio\MotivoReprovacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelarLancamentoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'motivo_reprovacao_uuid' => $this->normalizeNullableString('motivo_reprovacao_uuid'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo_reprovacao_uuid' => ['nullable', 'uuid', Rule::exists(MotivoReprovacao::class, 'uuid')],
        ];
    }

    private function normalizeNullableString(string $field): ?string
    {
        $value = trim((string) $this->input($field, ''));

        return $value === '' ? null : $value;
    }
}
