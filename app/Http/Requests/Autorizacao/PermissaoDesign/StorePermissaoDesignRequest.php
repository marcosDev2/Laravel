<?php

namespace App\Http\Requests\Autorizacao\PermissaoDesign;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePermissaoDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pgsql.autorizacao.permissao_design', 'slug'),
            ],
            'descricao' => 'nullable|string|max:500',
            'modulo' => 'required|string|max:100',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => mb_strtoupper($this->input('slug') ?? ''),
            'modulo' => mb_strtoupper($this->input('modulo') ?? ''),
        ]);
    }
}
