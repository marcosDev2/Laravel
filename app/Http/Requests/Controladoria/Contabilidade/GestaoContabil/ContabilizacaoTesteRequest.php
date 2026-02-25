<?php

namespace App\Http\Requests\Controladoria\Contabilidade\GestaoContabil;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContabilizacaoTesteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'empresa_uuid' => ['required', 'uuid', Rule::exists('empresa', 'uuid')],
            'valor_a_contabilizar' => ['required', 'numeric', 'gt:0'],
            'pessoa_uuid' => ['nullable', 'uuid', Rule::exists('pessoa', 'uuid')],
            'documento' => ['nullable', 'string', 'max:120'],
            'data_lancamento' => ['nullable', 'date'],
        ];
    }
}
