<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListCategoriasFinanceirasPorPessoaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $origens = $this->input('origens');

        if (is_string($origens)) {
            $origens = array_values(array_filter(array_map(
                static fn (string $item) => strtolower(trim($item)),
                explode(',', $origens)
            )));
        }

        $this->merge([
            'uuid_pessoa' => $this->route('uuid_pessoa'),
            'origens' => $origens,
        ]);
    }

    public function rules(): array
    {
        return [
            'uuid_pessoa' => ['required', 'uuid', Rule::exists('pessoa', 'uuid')],
            'tipo_vinculo' => ['sometimes', 'string', Rule::in(['ambos', 'cliente', 'fornecedor'])],
            'origens' => ['sometimes', 'array', 'min:1'],
            'origens.*' => ['string', Rule::in(['cliente', 'fornecedor'])],
            'tipo' => ['sometimes', 'integer', Rule::in([0, 1])],
            'somente_ativos' => ['sometimes', 'boolean'],
        ];
    }
}
