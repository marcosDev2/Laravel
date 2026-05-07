<?php

namespace App\Http\Requests\Lancamento;

use Illuminate\Foundation\Http\FormRequest;

class CalculoFreteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'aplicar_quebra' => ['required', 'boolean'],
            'recalcular_frete' => ['required', 'boolean'],
            'tolerancia' => ['required', 'numeric', 'min:0'],
            'tipo_quebra' => ['required', 'string', 'max:20'],
            'ppt_motorista' => ['required', 'numeric'],
            'valor_frete' => ['required', 'numeric'],
            'valor_acrescimo' => ['required', 'numeric'],
            'gris' => ['required', 'numeric'],
            'irrf' => ['required', 'numeric'],
            'inss' => ['required', 'numeric'],
            'sest' => ['required', 'numeric'],
            'icms' => ['required', 'numeric'],
            'taxa' => ['required', 'numeric'],
            'peso_carga' => ['required', 'numeric', 'gt:0'],
            'peso_chegada' => ['required', 'numeric', 'min:0'],
            'valor_mercadoria' => ['required', 'numeric', 'min:0'],
            'valor_adiantamentos' => ['required', 'numeric'],
            'valor_pedagio' => ['required', 'numeric'],
            'valor_estadia' => ['required', 'numeric'],
            'outros' => ['required', 'numeric'],
            'pedagio_no_adiantamento' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'peso_carga.gt' => 'O peso de carga deve ser maior que zero.',
        ];
    }
}
