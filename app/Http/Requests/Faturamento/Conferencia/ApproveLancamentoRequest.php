<?php

namespace App\Http\Requests\Faturamento\Conferencia;

use App\Enums\LancamentoStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveLancamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lancamento_status' => [
                'required',
                'string',
                Rule::in([LancamentoStatus::APROVADO->value]),
            ],
        ];
    }
}
