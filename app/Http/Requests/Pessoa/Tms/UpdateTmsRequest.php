<?php

namespace App\Http\Requests\Pessoa\Tms;

use App\Models\Pessoa\Tms;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uuid = $this->route('uuid');

        return [
            'tms' => ['required', 'uuid'],
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tms', 'nome')->ignore($uuid, 'uuid'),
            ],
            'ativo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'tms.required' => 'O identificador é obrigatório.',
            'tms.uuid' => 'O identificador deve ser um UUID válido.',
            'nome.required' => 'O nome é obrigatório.',
            'nome.max' => 'O nome deve ter no máximo 100 caracteres.',
            'nome.unique' => 'Já existe um registro com esse nome.',
            'ativo.required' => 'O campo ativo é obrigatório.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nome' => trim($this->nome)]);
    }

    public function validationData(): array
    {
        return array_merge($this->all(), ['tms' => $this->route('uuid')]);
    }
}
