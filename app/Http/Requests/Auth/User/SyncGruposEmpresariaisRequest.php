<?php

namespace App\Http\Requests\Auth\User;

use Illuminate\Foundation\Http\FormRequest;

class SyncGruposEmpresariaisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grupo_ids' => ['present', 'array'],
            'grupo_ids.*' => ['required', 'uuid', 'exists:' . config('database.default') . '.autorizacao.grupo_empresarial_grupo,uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'grupo_ids.present' => 'É necessário informar o campo de grupos empresariais.',
            'grupo_ids.array' => 'Os grupos devem ser um array.',
            'grupo_ids.*.uuid' => 'Cada grupo deve ser um UUID válido.',
            'grupo_ids.*.exists' => 'O grupo empresarial informado não existe.',
        ];
    }
}
