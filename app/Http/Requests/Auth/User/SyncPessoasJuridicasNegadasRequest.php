<?php

namespace App\Http\Requests\Auth\User;

use Illuminate\Foundation\Http\FormRequest;

class SyncPessoasJuridicasNegadasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuids' => ['present', 'array'],
            'pessoa_uuids.*' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_uuids.present' => 'É necessário informar o campo de pessoas jurídicas.',
            'pessoa_uuids.array' => 'As pessoas jurídicas devem ser um array.',
            'pessoa_uuids.*.uuid' => 'Cada pessoa deve ser um UUID válido.',
        ];
    }
}
