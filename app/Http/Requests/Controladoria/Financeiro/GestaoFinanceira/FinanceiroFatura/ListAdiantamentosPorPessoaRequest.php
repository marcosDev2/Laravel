<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListAdiantamentosPorPessoaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'uuid_pessoa' => $this->route('uuid_pessoa'),
        ]);
    }

    public function rules(): array
    {
        return [
            'uuid_pessoa' => ['required', 'uuid', Rule::exists('pessoa', 'uuid')],
        ];
    }
}
