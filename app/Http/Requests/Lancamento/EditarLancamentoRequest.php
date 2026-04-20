<?php

namespace App\Http\Requests\Lancamento;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EditarLancamentoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('numero_doc')) {
            $numeroDoc = trim((string) $this->input('numero_doc'));
            $merge['numero_doc'] = ltrim($numeroDoc, '0');
        }

        if ($this->has('peso_chegada') && is_string($this->input('peso_chegada')) && trim((string) $this->input('peso_chegada')) === '') {
            $merge['peso_chegada'] = null;
        }

        if ($this->has('valor') && is_string($this->input('valor')) && trim((string) $this->input('valor')) === '') {
            $merge['valor'] = null;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            throw new HttpException(401, 'Unauthenticated.');
        }

        $token = $user->currentAccessToken();

        if (
            $token === null
            || $token->contexto_tipo_pessoa !== 'posto'
            || blank($token->contexto_pessoa_uuid)
        ) {
            throw new HttpException(403, 'Apenas usuarios posto podem alterar lancamentos de posto.');
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'numero_doc' => ['required', 'string', 'max:120'],
            'tipo_documento_uuid' => ['required', 'uuid', Rule::exists('tipo_documento', 'uuid')],
            'valor' => ['required', 'numeric', 'min:0.01'],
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
            'numero_doc.required' => 'O numero do documento nao foi preenchido corretamente!',
            'tipo_documento_uuid.required' => 'O tipo de documento e obrigatorio.',
            'tipo_documento_uuid.uuid' => 'O tipo de documento informado e invalido.',
            'tipo_documento_uuid.exists' => 'O tipo de documento informado nao existe.',
            'valor.required' => 'O valor e obrigatorio para a atualizacao.',
            'valor.numeric' => 'O valor deve ser um numero valido.',
            'valor.min' => 'O valor deve ser maior que zero.',
            'peso_chegada.numeric' => 'O campo Peso Chegada deve ser numerico.',
            'peso_chegada.min' => 'O campo Peso Chegada nao pode ser negativo.',
            'peso_chegada.max' => 'O campo Peso Chegada excede o limite permitido.',
            'arquivos.array' => 'Os arquivos devem ser informados em lista.',
            'arquivos.max' => 'Nao e permitido enviar mais de 10 arquivos.',
            'arquivos.*.file' => 'Cada item em arquivos deve ser um arquivo valido.',
            'arquivos.*.mimes' => 'Cada arquivo deve ser PDF, PNG ou JPEG.',
            'arquivos.*.max' => 'Cada arquivo nao pode ser maior que '.config('arquivos.max_size_mb').'MB.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator): void {
            $tipoDocumentoUuid = $this->input('tipo_documento_uuid');

            if (! is_string($tipoDocumentoUuid) || trim($tipoDocumentoUuid) === '') {
                return;
            }

            $tipoDocumento = DB::table('faturamento.tipo_documento')
                ->select(['uuid', 'nome', 'sigla'])
                ->where('uuid', $tipoDocumentoUuid)
                ->first();

            if (! $tipoDocumento) {
                return;
            }

            $pesoChegada = $this->input('peso_chegada');
            $hasPesoChegada = $this->has('peso_chegada');
            $pesoChegadaAtual = $this->currentPesoChegada();
            $isSaldo = $this->isSaldoDocument($tipoDocumento->nome, $tipoDocumento->sigla);

            if ($isSaldo) {
                if ($hasPesoChegada && ($pesoChegada === null || $pesoChegada === '')) {
                    $validator->errors()->add('peso_chegada', 'O campo Peso Chegada e obrigatorio!');

                    return;
                }

                if (! $hasPesoChegada && ($pesoChegadaAtual === null || $pesoChegadaAtual === '')) {
                    $validator->errors()->add('peso_chegada', 'O campo Peso Chegada e obrigatorio!');
                }

                return;
            }

            if ($hasPesoChegada && $pesoChegada !== null && $pesoChegada !== '') {
                $validator->errors()->add('peso_chegada', 'O campo Peso Chegada nao pode ser preenchido!');
            }
        });
    }

    private function currentPesoChegada(): mixed
    {
        $lancamentoItemUuid = (string) $this->route('lancamento_item_uuid');

        if ($lancamentoItemUuid === '') {
            return null;
        }

        return DB::table('lancamento.lancamento_item')
            ->where('uuid', $lancamentoItemUuid)
            ->value('peso_chegada');
    }

    private function isSaldoDocument(?string $nome, ?string $sigla): bool
    {
        return strtoupper(trim((string) $nome)) === 'SALDO'
            || strtoupper(trim((string) $sigla)) === 'SD';
    }
}
