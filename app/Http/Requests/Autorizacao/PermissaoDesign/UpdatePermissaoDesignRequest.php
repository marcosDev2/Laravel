<?php

namespace App\Http\Requests\Autorizacao\PermissaoDesign;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissaoDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $designId = $this->route('id');

        return [
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('pgsql.autorizacao.permissao_design', 'slug')->ignore($designId, 'uuid'),
            ],
            'descricao' => 'sometimes|nullable|string|max:500',
            'modulo' => 'sometimes|required|string|max:100',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('slug')) {
            $this->merge(['slug' => mb_strtoupper($this->input('slug'))]);
        }
        if ($this->has('modulo')) {
            $this->merge(['modulo' => mb_strtoupper($this->input('modulo'))]);
        }
    }
}
