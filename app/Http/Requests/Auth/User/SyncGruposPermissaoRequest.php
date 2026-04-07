<?php

namespace App\Http\Requests\Auth\User;

use App\Rules\Autorizacao\GrupoPermissaoDisponivelParaContexto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncGruposPermissaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grupo_ids' => ['present', 'array'],
            'grupo_ids.*' => [
                'required',
                'uuid',
                Rule::exists(config('database.default') . '.autorizacao.permissao_grupo', 'uuid')
                    ->where(fn ($query) => $query->whereNull('deleted_at')),
                new GrupoPermissaoDisponivelParaContexto(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'grupo_ids.present' => 'É necessário informar o campo de grupos.',
            'grupo_ids.array' => 'Os grupos devem ser um array.',
            'grupo_ids.*.uuid' => 'Cada grupo deve ser um UUID válido.',
            'grupo_ids.*.exists' => 'O grupo informado não existe.',
        ];
    }
}
