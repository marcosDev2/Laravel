<?php

namespace App\Http\Requests\Faturamento\Fatura;

use Illuminate\Foundation\Http\FormRequest;

class SendFaturaEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'emails' => ['nullable', 'array'],
            'emails.*' => ['email'],
            'assunto' => ['nullable', 'string', 'max:255'],
            'mensagem' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
