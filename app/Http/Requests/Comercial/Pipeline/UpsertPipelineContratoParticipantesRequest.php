<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class UpsertPipelineContratoParticipantesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'participantes' => ['required', 'array'],
            'participantes.*.tipo' => ['required', 'string', 'in:FIADOR,REPRESENTANTE_LEGAL'],
            'participantes.*.nome' => ['required', 'string', 'max:200'],
            'participantes.*.cpf_cnpj' => ['required', 'string', 'regex:/^(\d{11}|\d{14})$/'],
            'participantes.*.email' => ['required', 'email', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'participantes.required' => 'A lista de participantes do contrato e obrigatoria.',
            'participantes.array' => 'A lista de participantes do contrato deve ser um array valido.',
            'participantes.*.tipo.required' => 'O tipo do participante e obrigatorio.',
            'participantes.*.tipo.in' => 'O tipo do participante deve ser FIADOR ou REPRESENTANTE_LEGAL.',
            'participantes.*.nome.required' => 'O nome do participante e obrigatorio.',
            'participantes.*.nome.max' => 'O nome do participante nao pode ter mais de 200 caracteres.',
            'participantes.*.cpf_cnpj.required' => 'O CPF/CNPJ do participante e obrigatorio.',
            'participantes.*.cpf_cnpj.regex' => 'O CPF/CNPJ do participante deve ter 11 ou 14 digitos.',
            'participantes.*.email.required' => 'O e-mail do participante e obrigatorio.',
            'participantes.*.email.email' => 'O e-mail do participante deve ser valido.',
            'participantes.*.email.max' => 'O e-mail do participante nao pode ter mais de 200 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $participantes = $this->input('participantes');

        if (! is_array($participantes)) {
            return;
        }

        $this->merge([
            'participantes' => array_map(function ($participante) {
                if (! is_array($participante)) {
                    return $participante;
                }

                return array_merge($participante, [
                    'tipo' => mb_strtoupper(trim((string) ($participante['tipo'] ?? ''))),
                    'nome' => trim((string) ($participante['nome'] ?? '')),
                    'cpf_cnpj' => preg_replace('/\D/', '', (string) ($participante['cpf_cnpj'] ?? '')),
                    'email' => mb_strtolower(trim((string) ($participante['email'] ?? ''))),
                ]);
            }, $participantes),
        ]);
    }
}
