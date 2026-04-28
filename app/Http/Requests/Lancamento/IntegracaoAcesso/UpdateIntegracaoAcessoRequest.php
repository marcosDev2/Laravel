<?php

namespace App\Http\Requests\Lancamento\IntegracaoAcesso;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIntegracaoAcessoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $payload = $this->all();

        if (! array_key_exists('pessoa_uuid', $payload) && array_key_exists('transportadora_uuid', $payload)) {
            $payload['pessoa_uuid'] = $payload['transportadora_uuid'];
        }

        if (! array_key_exists('emitente_uuids', $payload) && array_key_exists('emitente_pessoa_uuids', $payload)) {
            $payload['emitente_uuids'] = $payload['emitente_pessoa_uuids'];
        }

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
            'pessoa_uuid' => ['sometimes', 'uuid', Rule::exists('transportadora', 'pessoa_uuid')],
            'produto_codigo' => ['sometimes', 'string', 'max:80'],
            'emitente_uuids' => ['sometimes', 'array', 'size:1'],
            'emitente_uuids.*' => ['uuid', Rule::exists('empresa', 'pessoa_uuid')],
            'parametros' => ['sometimes', 'array'],
            'parametros.*' => ['nullable'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'emitente_uuids.size' => 'Somente um emitente e permitido por produto e transportadora.',
        ];
    }
}
