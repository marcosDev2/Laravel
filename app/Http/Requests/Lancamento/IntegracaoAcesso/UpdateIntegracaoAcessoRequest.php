<?php

namespace App\Http\Requests\Lancamento\IntegracaoAcesso;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIntegracaoAcessoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $payload = $this->all();

        if (array_key_exists('produto_codigo', $payload)) {
            $payload['produto_codigo'] = strtoupper(trim((string) $payload['produto_codigo']));
        }

        if (is_array($payload['parametros'] ?? null) && array_key_exists('contratante_rntrc', $payload['parametros'])) {
            $payload['parametros']['contratante_rntrc'] = preg_replace(
                '/\D/',
                '',
                (string) $payload['parametros']['contratante_rntrc']
            );
        }

        $this->replace($payload);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transportadora_uuid' => ['sometimes', 'uuid', Rule::exists('transportadora', 'pessoa_uuid')],
            'produto_codigo' => ['sometimes', 'string', 'max:80'],
            'emitente_uuids' => ['sometimes', 'array', 'min:1'],
            'emitente_uuids.*' => ['uuid', Rule::exists('empresa', 'uuid')],
            'parametros' => ['sometimes', 'array'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
