<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo;

use App\Rules\Autorizacao\PessoaPodeVincularGrupoEmpresarial;
use App\Rules\Autorizacao\TipoPessoaPermitidoDisponivel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGrupoEmpresarialGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique(config('database.default') . '.autorizacao.grupo_empresarial_grupo', 'nome')
                    ->withoutTrashed()
                    ->ignore($this->route('id'), 'uuid'),
            ],
            'tipo_pessoa_permitido_uuid' => [
                'sometimes',
                'uuid',
                new TipoPessoaPermitidoDisponivel($this->route('id')),
            ],
            'pessoa_uuids' => ['sometimes', 'array'],
            'pessoa_uuids.*' => [
                'bail',
                'required',
                'uuid',
                'distinct',
                'exists:' . config('database.default') . '.crm.pessoa,uuid',
                new PessoaPodeVincularGrupoEmpresarial(
                    $this->input('tipo_pessoa_permitido_uuid'),
                    $this->route('id')
                ),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nome')) {
            $this->merge(['nome' => mb_strtoupper($this->nome)]);
        }
    }

    public function messages(): array
    {
        return [
            'tipo_pessoa_permitido_uuid.uuid' => 'O tipo permitido deve ser um UUID válido.',
            'nome.unique' => 'O nome do grupo empresarial já está em uso.',
            'pessoa_uuids.array' => 'As pessoas devem ser um array.',
            'pessoa_uuids.*.uuid' => 'Cada pessoa deve ser um UUID válido.',
            'pessoa_uuids.*.distinct' => 'Não é permitido repetir pessoa.',
            'pessoa_uuids.*.exists' => 'A pessoa informada não foi encontrada.',
        ];
    }
}
