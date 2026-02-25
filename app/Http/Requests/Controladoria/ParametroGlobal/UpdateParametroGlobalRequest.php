<?php

namespace App\Http\Requests\Controladoria\ParametroGlobal;

use Illuminate\Foundation\Http\FormRequest;

class UpdateParametroGlobalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'taxa_juros' => ['sometimes', 'numeric', 'min:0'],
            'taxa_multa' => ['sometimes', 'numeric', 'min:0'],
            'tipo_juros' => ['sometimes', 'string', 'size:1', 'in:S,C'],
        ];
    }
}
