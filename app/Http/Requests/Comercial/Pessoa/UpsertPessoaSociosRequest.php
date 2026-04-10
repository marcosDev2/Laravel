<?php

namespace App\Http\Requests\Comercial\Pessoa;

use Illuminate\Foundation\Http\FormRequest;

class UpsertPessoaSociosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'socios' => ['required', 'array', 'min:1'],
            'socios.*.cpf_cnpj' => ['required', 'string', 'cpf_cnpj', 'max:18'],
            'socios.*.nome' => ['required', 'string', 'max:255'],
            'socios.*.qualificacao' => ['required', 'uuid', 'exists:qualificacao_socio,uuid'],
            'socios.*.cota' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'socios.required' => 'A lista de socios e obrigatoria.',
            'socios.array' => 'A lista de socios deve ser um array valido.',
            'socios.min' => 'Informe ao menos um socio.',
            'socios.*.cpf_cnpj.required' => 'O CPF/CNPJ do socio e obrigatorio.',
            'socios.*.cpf_cnpj.cpf_cnpj' => 'O CPF/CNPJ do socio deve ser valido.',
            'socios.*.nome.required' => 'O nome do socio e obrigatorio.',
            'socios.*.nome.max' => 'O nome do socio nao pode ter mais de 255 caracteres.',
            'socios.*.qualificacao.required' => 'A qualificacao do socio e obrigatoria.',
            'socios.*.qualificacao.uuid' => 'A qualificacao do socio deve ser um UUID valido.',
            'socios.*.qualificacao.exists' => 'A qualificacao do socio informada nao foi encontrada.',
            'socios.*.cota.required' => 'A cota do socio e obrigatoria.',
            'socios.*.cota.numeric' => 'A cota do socio deve ser numerica.',
            'socios.*.cota.min' => 'A cota do socio nao pode ser negativa.',
            'socios.*.cota.max' => 'A cota do socio nao pode ser maior que 100.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $socios = $this->input('socios');

        if (! is_array($socios)) {
            return;
        }

        $this->merge([
            'socios' => array_map(function ($socio) {
                if (! is_array($socio)) {
                    return $socio;
                }

                $cpfCnpj = preg_replace('/\D/', '', (string) ($socio['cpf_cnpj'] ?? ''));
                $nome = trim((string) ($socio['nome'] ?? ''));
                $qualificacao = trim((string) ($socio['qualificacao'] ?? ''));

                return array_merge($socio, [
                    'cpf_cnpj' => $cpfCnpj,
                    'nome' => $nome,
                    'qualificacao' => $qualificacao,
                ]);
            }, $socios),
        ]);
    }
}
