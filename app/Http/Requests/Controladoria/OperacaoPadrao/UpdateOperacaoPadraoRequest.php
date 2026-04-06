<?php

namespace App\Http\Requests\Controladoria\OperacaoPadrao;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateOperacaoPadraoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descricao' => ['sometimes', 'string'],
            'ativo' => ['sometimes', 'boolean'],
            'precisa_fluxo' => ['sometimes', 'boolean'],
            'empresas' => ['sometimes', 'array', 'min:1'],
            'empresas.*.uuid' => ['nullable', 'uuid'],
            'empresas.*.historico_uuid' => ['required', 'uuid'],
            'empresas.*.empresa_uuid' => ['nullable', 'uuid'],
            'empresas.*.pessoa_uuid' => ['nullable', 'uuid'],
            'empresas.*.centro_de_custo_uuid' => ['nullable', 'uuid'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $empresas = $this->input('empresas');
            if (!is_array($empresas)) {
                return;
            }

            foreach ($empresas as $index => $empresa) {
                if (!is_array($empresa)) {
                    continue;
                }

                $empresaUuid = trim((string) ($empresa['empresa_uuid'] ?? ''));
                $pessoaUuid = trim((string) ($empresa['pessoa_uuid'] ?? ''));

                if ($empresaUuid === '' && $pessoaUuid === '') {
                    $validator->errors()->add(
                        "empresas.{$index}.pessoa_uuid",
                        'Informe pessoa_uuid ou empresa_uuid.'
                    );
                }
            }
        });
    }
}
