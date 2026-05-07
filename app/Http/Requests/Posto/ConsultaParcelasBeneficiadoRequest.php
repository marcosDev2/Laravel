<?php

namespace App\Http\Requests\Posto;

use Illuminate\Foundation\Http\FormRequest;

class ConsultaParcelasBeneficiadoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $beneficiado = $this->input('cnpj_cpf_beneficiado', $this->input('cpf_cnpj_motorista'));
        $cte = $this->input('cte', $this->input('numero_documento'));
        $transportadora = $this->input('cpf_cnpj_transportadora');
        $placa = $this->input('placa_caminhao', $this->input('placa'));

        $merge = [];

        if ($beneficiado !== null) {
            $merge['cnpj_cpf_beneficiado'] = preg_replace('/\D/', '', (string) $beneficiado);
        }

        if ($cte !== null) {
            $merge['cte'] = trim((string) $cte);
        }

        if ($transportadora !== null) {
            $merge['cpf_cnpj_transportadora'] = preg_replace('/\D/', '', (string) $transportadora);
        }

        if ($placa !== null) {
            $merge['placa_caminhao'] = strtoupper(trim((string) $placa));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cnpj_cpf_beneficiado' => ['sometimes', 'string', 'max:20'],
            'cte' => ['sometimes', 'string', 'max:120'],
            'cpf_cnpj_transportadora' => ['sometimes', 'string', 'max:20'],
            'placa_caminhao' => ['sometimes', 'string', 'max:20'],
        ];
    }
}
