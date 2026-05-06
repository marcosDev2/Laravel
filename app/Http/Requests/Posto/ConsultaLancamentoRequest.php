<?php

namespace App\Http\Requests\Posto;

use App\Enums\LancamentoStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsultaLancamentoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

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

        if ($this->has('produto')) {
            $produtoCodigos = $this->input('produto');

            if (is_string($produtoCodigos)) {
                $produtoCodigos = array_values(array_filter(array_map(
                    static fn (string $value) => strtoupper(trim($value)),
                    explode(',', $produtoCodigos)
                )));
            } elseif (is_array($produtoCodigos)) {
                $produtoCodigos = array_values(array_filter(array_map(
                    static fn ($value) => is_string($value) ? strtoupper(trim($value)) : $value,
                    $produtoCodigos
                )));
            }

            $merge['produto'] = $produtoCodigos;
        }

        if ($merge !== []) {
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
            'empresa_uuid' => ['sometimes', 'uuid', Rule::exists('empresa', 'uuid')],
            'transportadora_uuid' => ['sometimes', 'uuid', Rule::exists('transportadora', 'pessoa_uuid')],
            'tipo_documento_uuid' => ['sometimes', 'uuid', Rule::exists('tipo_documento', 'uuid')],
            'numero_doc' => ['sometimes', 'string', 'max:120'],
            'numero_documento' => ['sometimes', 'string', 'max:120'],
            'cpf_cnpj_motorista' => ['sometimes', 'string', 'max:20'],
            'cpf_cnpj_transportadora' => ['sometimes', 'string', 'max:20'],
            'placa' => ['sometimes', 'string', 'max:20'],
            'search' => ['sometimes', 'string', 'max:120'],
            'produto' => ['sometimes', 'array', 'min:1'],
            'produto.*' => ['string', 'max:80'],
            'data_inicial' => ['sometimes', 'date'],
            'data_final' => ['sometimes', 'date', 'after_or_equal:data_inicial'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'status' => [
                'sometimes',
                function (string $attribute, mixed $value, \Closure $fail) use ($statusValues) {
                    if (is_string($value)) {
                        if (! in_array($value, $statusValues, true)) {
                            $fail('O campo status informado e invalido.');
                        }

                        return;
                    }

                    if (is_array($value)) {
                        foreach ($value as $status) {
                            if (! in_array($status, $statusValues, true)) {
                                $fail('O campo status informado e invalido.');

                                return;
                            }
                        }

                        return;
                    }

                    $fail('O campo status deve ser string ou array.');
                },
            ],
        ];
    }
}
