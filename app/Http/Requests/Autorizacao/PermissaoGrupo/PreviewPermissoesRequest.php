<?php

namespace App\Http\Requests\Autorizacao\PermissaoGrupo;

use App\Rules\Autorizacao\GrupoPermissaoDisponivelParaContexto;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreviewPermissoesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(PermissaoGrupoAccessService::class)->currentUserIsSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'grupo_ids' => ['present', 'array'],
            'grupo_ids.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists(config('database.default').'.autorizacao.permissao_grupo', 'uuid')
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
            'grupo_ids.*.distinct' => 'Não é permitido repetir grupo.',
            'grupo_ids.*.exists' => 'Um ou mais grupos informados não existem.',
        ];
    }
}
