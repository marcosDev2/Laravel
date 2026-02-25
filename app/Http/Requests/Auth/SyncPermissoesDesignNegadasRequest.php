<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class SyncPermissoesDesignNegadasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permissao_design_uuids' => 'required|array|min:0',
            'permissao_design_uuids.*' => 'string|exists:pgsql.autorizacao.permissao_design,uuid',
        ];
    }

    public function messages(): array
    {
        return [
            'permissao_design_uuids.required' => 'O campo permissões negadas é obrigatório.',
            'permissao_design_uuids.array' => 'As permissões devem ser um array.',
            'permissao_design_uuids.*.exists' => 'Uma ou mais permissões de design não foram encontradas.',
        ];
    }
}
