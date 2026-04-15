<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo;

use App\Rules\Autorizacao\GrupoEmpresarialDisponivelParaUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEmpresasPorGruposEmpresariaisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grupo_uuids' => ['present', 'array', 'min:1'],
            'grupo_uuids.*' => [
                'required',
                'uuid',
                'distinct',
                new GrupoEmpresarialDisponivelParaUsuario(),
                Rule::exists(config('database.default') . '.autorizacao.grupo_empresarial_grupo', 'uuid')
                    ->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'grupo_uuids.present' => 'É necessário informar o campo de grupos empresariais.',
            'grupo_uuids.array' => 'Os grupos devem ser um array.',
            'grupo_uuids.min' => 'Informe ao menos um grupo empresarial.',
            'grupo_uuids.*.uuid' => 'Cada grupo deve ser um UUID válido.',
            'grupo_uuids.*.distinct' => 'Não é permitido repetir grupo empresarial.',
            'grupo_uuids.*.exists' => 'O grupo empresarial informado não existe.',
        ];
    }
}
