<?php

namespace App\Http\Requests\Crm\GrupoEmpresarial;

use App\Support\Concerns\HandlesEmpresaUuidInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGrupoEmpresarialRequest extends FormRequest
{
    use HandlesEmpresaUuidInput;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uuid = $this->route('uuid');

        return [
            'grupo_empresarial' => ['required', 'uuid'],
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('grupo_empresarial', 'nome')->ignore($uuid, 'uuid'),
            ],
            'ativo' => ['required', 'boolean'],
            'empresa_uuids' => ['sometimes', 'array'],
            'empresa_uuids.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists(config('database.default') . '.crm.pessoa', 'uuid')->where(
                    fn($query) => $query
                        ->where('pf_pj', 'PJ')
                        ->where('empresa', true)
                        ->where('ativo', true)
                        ->whereNull('deleted_at')
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'grupo_empresarial.required' => 'O identificador é obrigatório.',
            'grupo_empresarial.uuid' => 'O identificador deve ser um UUID válido.',
            'nome.required' => 'O nome é obrigatório.',
            'nome.max' => 'O nome deve ter no máximo 100 caracteres.',
            'nome.unique' => 'Já existe um registro com esse nome.',
            'ativo.required' => 'O campo ativo é obrigatório.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
            'empresa_uuids.array' => 'As empresas devem ser informadas em formato de lista.',
            'empresa_uuids.*.required' => 'Cada empresa informada é obrigatória.',
            'empresa_uuids.*.uuid' => 'Cada empresa deve ser um UUID válido.',
            'empresa_uuids.*.distinct' => 'Não é permitido repetir empresa.',
            'empresa_uuids.*.exists' => 'A empresa informada não foi encontrada ou não pode ser vinculada.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if (is_string($this->nome)) {
            $data['nome'] = trim($this->nome);
        }

        $input = $this->all();

        foreach ($this->empresaUuidKeys() as $key) {
            if (array_key_exists($key, $input)) {
                $data['empresa_uuids'] = $this->normalizeEmpresaUuidsValue($input[$key]);
                break;
            }
        }

        $this->merge($data);
    }

    public function validationData(): array
    {
        return array_merge($this->all(), ['grupo_empresarial' => $this->route('uuid')]);
    }
}
