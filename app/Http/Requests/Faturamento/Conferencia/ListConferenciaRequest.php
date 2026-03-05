<?php

namespace App\Http\Requests\Faturamento\Conferencia;

use App\Enums\LancamentoStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListConferenciaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->filled('beneficiado_uuid') && !$this->filled('beneficiario_uuid')) {
            $merge['beneficiario_uuid'] = $this->input('beneficiado_uuid');
        }

        if ($this->has('status')) {
            $status = $this->input('status');

            if (is_string($status)) {
                $parsed = array_values(array_filter(array_map(
                    fn (string $value) => strtoupper(trim($value)),
                    explode(',', $status)
                )));

                $merge['status'] = count($parsed) <= 1 ? ($parsed[0] ?? null) : $parsed;
            } elseif (is_array($status)) {
                $merge['status'] = array_values(array_filter(array_map(
                    fn ($value) => is_string($value) ? strtoupper(trim($value)) : $value,
                    $status
                )));
            }
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $statusValues = array_map(fn (LancamentoStatus $status) => $status->value, LancamentoStatus::cases());

        return [
            'beneficiario_uuid' => ['sometimes', 'uuid', Rule::exists('pessoa', 'uuid')],
            'beneficiado_uuid' => ['sometimes', 'uuid'],
            'transportadora_uuid' => ['sometimes', 'uuid', Rule::exists('transportadora', 'pessoa_uuid')],
            'produto' => ['sometimes', 'string', 'max:120'],
            'status' => [
                'sometimes',
                function (string $attribute, mixed $value, \Closure $fail) use ($statusValues) {
                    if (is_string($value)) {
                        if (!in_array($value, $statusValues, true)) {
                            $fail('O campo status informado e invalido.');
                        }
                        return;
                    }

                    if (is_array($value)) {
                        foreach ($value as $status) {
                            if (!in_array($status, $statusValues, true)) {
                                $fail('O campo status informado e invalido.');
                                return;
                            }
                        }
                        return;
                    }

                    $fail('O campo status deve ser string ou array.');
                },
            ],
            'documento' => ['sometimes', 'string', 'max:120'],
            'tipo_documento' => ['sometimes', 'string', 'max:120'],
            'data_inicial' => ['sometimes', 'date'],
            'data_final' => ['sometimes', 'date', 'after_or_equal:data_inicial'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
