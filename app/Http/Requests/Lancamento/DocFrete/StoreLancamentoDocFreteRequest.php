<?php

namespace App\Http\Requests\Lancamento\DocFrete;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLancamentoDocFreteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        $data = $this->input('data');

        if (is_string($data) && trim($data) !== '') {
            $decoded = json_decode($data, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $payload = array_merge($payload, $decoded);
            }
        } elseif (is_array($data)) {
            $payload = array_merge($payload, $data);
        }

        if (array_key_exists('numero_doc', $payload)) {
            $numeroDoc = trim((string) $payload['numero_doc']);
            $payload['numero_doc'] = ltrim($numeroDoc, '0');
        }

        if (array_key_exists('peso_chegada', $payload)) {
            $pesoChegada = $payload['peso_chegada'];

            if (is_string($pesoChegada) && trim($pesoChegada) === '') {
                $payload['peso_chegada'] = null;
            }
        }

        unset($payload['data']);

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        return [
            'numero_doc' => ['required', 'string', 'max:120'],
            'empresa_uuid' => ['required', 'uuid', Rule::exists('empresa', 'uuid')],
            'transportadora_uuid' => ['required', 'uuid', Rule::exists('transportadora', 'pessoa_uuid')],
            'tipo_documento_uuid' => ['required', 'uuid', Rule::exists('tipo_documento', 'uuid')],
            'valor' => [Rule::requiredIf(fn () => $this->hasFile('arquivos')), 'nullable', 'numeric', 'min:0.01'],
            'peso_chegada' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999'],
            'arquivos' => ['sometimes', 'array', 'max:10'],
            'arquivos.*' => [
                'file',
                'mimes:pdf,png,jpeg,jpg',
                'max:'.((int) config('arquivos.max_size_mb') * 1024),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'numero_doc.required' => 'O numero do documento e obrigatorio.',
            'numero_doc.string' => 'O numero do documento deve ser um texto valido.',
            'numero_doc.max' => 'O numero do documento nao pode ter mais de 120 caracteres.',
            'empresa_uuid.required' => 'A empresa e obrigatoria.',
            'empresa_uuid.uuid' => 'A empresa deve ser um UUID valido.',
            'empresa_uuid.exists' => 'A empresa informada nao existe.',
            'transportadora_uuid.required' => 'A transportadora e obrigatoria.',
            'transportadora_uuid.uuid' => 'A transportadora deve ser um UUID valido.',
            'transportadora_uuid.exists' => 'A transportadora informada nao existe.',
            'tipo_documento_uuid.required' => 'O tipo de documento e obrigatorio.',
            'tipo_documento_uuid.uuid' => 'O tipo de documento deve ser um UUID valido.',
            'tipo_documento_uuid.exists' => 'O tipo de documento informado nao existe.',
            'valor.required' => 'O valor e obrigatorio quando ha arquivos anexados.',
            'valor.numeric' => 'O valor deve ser um numero valido.',
            'valor.min' => 'O valor deve ser maior que zero.',
            'peso_chegada.numeric' => 'O peso de chegada deve ser um numero valido.',
            'peso_chegada.min' => 'O peso de chegada deve ser maior ou igual a zero.',
            'peso_chegada.max' => 'O peso de chegada nao pode ser maior que 99999.',
            'arquivos.array' => 'Os arquivos devem ser informados em uma lista.',
            'arquivos.max' => 'Nao e permitido enviar mais de 10 arquivos.',
            'arquivos.*.file' => 'Cada item deve ser um arquivo valido.',
            'arquivos.*.mimes' => 'Cada arquivo deve ser do tipo PDF, PNG ou JPEG.',
            'arquivos.*.max' => 'Cada arquivo nao pode ser maior que '.config('arquivos.max_size_mb').'MB.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validatePesoChegadaETipoDocumento($validator);
        });
    }

    private function validatePesoChegadaETipoDocumento(Validator $validator): void
    {
        $tipoDocumentoUuid = $this->input('tipo_documento_uuid');

        if (! is_string($tipoDocumentoUuid) || ! Str::isUuid($tipoDocumentoUuid)) {
            return;
        }

        $sigla = DB::table('faturamento.tipo_documento')
            ->where('uuid', $tipoDocumentoUuid)
            ->value('sigla');

        if (! is_string($sigla) || $sigla === '') {
            return;
        }

        $isSaldo = strtoupper($sigla) === 'SD';
        $pesoChegada = $this->input('peso_chegada');
        $valor = $this->input('valor');

        if ($isSaldo) {
            if ($pesoChegada === null) {
                $validator->errors()->add('peso_chegada', 'O peso de chegada e obrigatorio quando o tipo do documento e saldo.');
            }

            if (is_numeric($valor) && (float) $valor > 25000) {
                $validator->errors()->add('valor', 'O valor maximo para documento saldo e R$ 25.000,00.');
            }

            return;
        }

        if ($pesoChegada !== null) {
            $validator->errors()->add('peso_chegada', 'Peso de chegada so e permitido quando o tipo do documento e saldo.');
        }

        if (is_numeric($valor) && (float) $valor > 35000) {
            $validator->errors()->add('valor', 'O valor maximo para este tipo de documento e R$ 35.000,00.');
        }
    }
}
