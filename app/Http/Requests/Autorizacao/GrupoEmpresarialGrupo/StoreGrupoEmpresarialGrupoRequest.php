<?php

namespace App\Http\Requests\Autorizacao\GrupoEmpresarialGrupo;

use Illuminate\Foundation\Http\FormRequest;

class StoreGrupoEmpresarialGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255', 'unique:' . config('database.default') . '.autorizacao.grupo_empresarial_grupo,nome'],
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
        ];
    }
}
