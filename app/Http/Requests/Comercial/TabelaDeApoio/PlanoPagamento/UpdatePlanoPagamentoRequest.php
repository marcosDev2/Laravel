<?php

namespace App\Http\Requests\Comercial\TabelaDeApoio\PlanoPagamento;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePlanoPagamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'ativo' => ['sometimes', 'boolean'],
            'parcela_quantidade' => ['required', 'integer', 'min:1'],
            'parcela_prazo' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do plano de pagamento e obrigatorio.',
            'nome.string' => 'O nome do plano de pagamento deve ser um texto valido.',
            'nome.max' => 'O nome do plano de pagamento nao pode ter mais de 255 caracteres.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
            'parcela_quantidade.required' => 'A quantidade de parcelas e obrigatoria.',
            'parcela_quantidade.integer' => 'A quantidade de parcelas deve ser um numero inteiro.',
            'parcela_quantidade.min' => 'A quantidade de parcelas deve ser maior que zero.',
            'parcela_prazo.required' => 'O prazo entre parcelas e obrigatorio.',
            'parcela_prazo.integer' => 'O prazo entre parcelas deve ser um numero inteiro.',
            'parcela_prazo.min' => 'O prazo entre parcelas deve ser maior que zero.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim((string) $this->input('nome', '')),
        ]);
    }
}
