<?php

namespace App\Http\Requests\Controladoria\ParametroGlobal;

use Illuminate\Foundation\Http\FormRequest;

class StoreParametroGlobalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'taxa_juros' => ['required', 'numeric', 'min:0'],
            'taxa_multa' => ['required', 'numeric', 'min:0'],
            'tipo_juros' => ['required', 'string', 'size:1', 'in:S,C'],
        ];
    }
}
