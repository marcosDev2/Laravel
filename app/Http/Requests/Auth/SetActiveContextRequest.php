<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetActiveContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grupo_uuid' => [
                'required',
                'uuid',
                Rule::exists(config('database.default') . '.autorizacao.grupo_empresarial_grupo', 'uuid'),
            ],
            'pessoa_uuid' => [
                'required',
                'uuid',
                Rule::exists(config('database.default') . '.crm.pessoa', 'uuid'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'grupo_uuid.required' => 'É necessário informar o grupo empresarial.',
            'grupo_uuid.uuid' => 'O grupo empresarial deve ser um UUID válido.',
            'grupo_uuid.exists' => 'O grupo empresarial informado não existe.',
            'pessoa_uuid.required' => 'É necessário informar a pessoa.',
            'pessoa_uuid.uuid' => 'A pessoa deve ser um UUID válido.',
            'pessoa_uuid.exists' => 'A pessoa informada não existe.',
        ];
    }
}
