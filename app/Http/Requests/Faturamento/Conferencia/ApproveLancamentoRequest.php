<?php

namespace App\Http\Requests\Faturamento\Conferencia;

use Illuminate\Foundation\Http\FormRequest;

class ApproveLancamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}
