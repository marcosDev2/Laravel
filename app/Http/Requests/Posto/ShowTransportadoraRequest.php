<?php

namespace App\Http\Requests\Posto;

use Illuminate\Foundation\Http\FormRequest;

class ShowTransportadoraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'internacional' => ['sometimes', 'boolean'],
        ];
    }
}
