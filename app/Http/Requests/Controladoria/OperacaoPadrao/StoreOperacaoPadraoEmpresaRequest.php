<?php

namespace App\Http\Requests\Controladoria\OperacaoPadrao;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreOperacaoPadraoEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'operacao_padrao_uuid' => ['required', 'uuid'],
            'empresa_uuid' => ['nullable', 'uuid'],
            'pessoa_uuid' => ['nullable', 'uuid'],
            'historico_uuid' => ['required', 'uuid'],
            'centro_de_custo_uuid' => ['nullable', 'uuid'],
            'conta_fluxo_uuid' => ['nullable', 'uuid'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $empresaUuid = trim((string) $this->input('empresa_uuid', ''));
            $pessoaUuid = trim((string) $this->input('pessoa_uuid', ''));

            if ($empresaUuid === '' && $pessoaUuid === '') {
                $validator->errors()->add('pessoa_uuid', 'Informe pessoa_uuid ou empresa_uuid.');
            }
        });
    }
}
