<?php

namespace App\Http\Requests\Comercial\Pipeline;

use Illuminate\Foundation\Http\FormRequest;

class SendPipelineEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'assunto' => ['nullable', 'string', 'max:255'],
            'mensagem' => ['nullable', 'string', 'max:5000'],
            'enviar_relacao_clientes_pdf' => ['nullable', 'boolean'],
            'enviar_apresentacao_comercial_pdf' => ['nullable', 'boolean'],
            'relacao_clientes_incluir_postos' => ['nullable', 'boolean'],
            'relacao_clientes_incluir_transportadoras' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'assunto.string' => 'O assunto deve ser um texto valido.',
            'assunto.max' => 'O assunto nao pode ter mais de 255 caracteres.',
            'mensagem.string' => 'A mensagem deve ser um texto valido.',
            'mensagem.max' => 'A mensagem nao pode ter mais de 5000 caracteres.',
            'enviar_relacao_clientes_pdf.boolean' => 'A flag de relacao de clientes deve ser verdadeira ou falsa.',
            'enviar_apresentacao_comercial_pdf.boolean' => 'A flag de apresentacao comercial deve ser verdadeira ou falsa.',
            'relacao_clientes_incluir_postos.boolean' => 'A flag de postos da relacao de clientes deve ser verdadeira ou falsa.',
            'relacao_clientes_incluir_transportadoras.boolean' => 'A flag de transportadoras da relacao de clientes deve ser verdadeira ou falsa.',
        ];
    }
}
