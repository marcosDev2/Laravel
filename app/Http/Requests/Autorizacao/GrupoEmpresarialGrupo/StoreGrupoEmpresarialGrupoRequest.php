<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo;

use App\Rules\Autorizacao\PessoaPodeVincularGrupoEmpresarial;
use App\Rules\Autorizacao\TipoPessoaPermitidoDisponivel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGrupoEmpresarialGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique(config('database.default') . '.autorizacao.grupo_empresarial_grupo', 'nome')
                    ->withoutTrashed(),
            ],
            'tipo_pessoa_permitido_uuid' => [
                'required',
                'uuid',
                new TipoPessoaPermitidoDisponivel(),
            ],
            'pessoa_uuids' => ['sometimes', 'array'],
            'pessoa_uuids.*' => [
                'bail',
                'required',
                'uuid',
                'distinct',
                'exists:' . config('database.default') . '.crm.pessoa,uuid',
                new PessoaPodeVincularGrupoEmpresarial($this->input('tipo_pessoa_permitido_uuid')),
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
            'nome.required' => 'O nome do grupo empresarial é obrigatório.',
            'nome.unique' => 'O nome do grupo empresarial já está em uso.',
            'tipo_pessoa_permitido_uuid.required' => 'O tipo permitido é obrigatório.',
            'tipo_pessoa_permitido_uuid.uuid' => 'O tipo permitido deve ser um UUID válido.',
            'pessoa_uuids.array' => 'As pessoas devem ser um array.',
            'pessoa_uuids.*.uuid' => 'Cada pessoa deve ser um UUID válido.',
            'pessoa_uuids.*.distinct' => 'Não é permitido repetir pessoa.',
            'pessoa_uuids.*.exists' => 'A pessoa informada não foi encontrada.',
        ];
    }
}
