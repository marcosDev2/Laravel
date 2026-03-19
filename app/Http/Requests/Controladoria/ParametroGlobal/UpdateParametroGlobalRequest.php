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
            'taxa_juros' => ['prohibited'],
            'taxa_multa' => ['prohibited'],
            'tipo_juros' => ['prohibited'],
        ];
    }
}
