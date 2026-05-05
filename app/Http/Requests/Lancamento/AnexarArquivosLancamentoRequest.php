<?php

namespace App\Http\Requests\Lancamento;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class AnexarArquivosLancamentoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $lancamentoItemUuid = $this->route('lancamento_item_uuid');

        if (is_string($lancamentoItemUuid) && trim($lancamentoItemUuid) !== '') {
            $this->merge(['lancamento_item_uuid' => $lancamentoItemUuid]);
        }

        if ($this->has('peso_chegada') && is_string($this->input('peso_chegada')) && trim((string) $this->input('peso_chegada')) === '') {
            $this->merge(['peso_chegada' => null]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lancamento_item_uuid' => ['required', 'uuid'],
            'peso_chegada' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999'],
            'arquivos' => ['required', 'array', 'min:1'],
            'arquivos.*' => ['file', 'max:5120'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $lancamentoItemUuid = $this->input('lancamento_item_uuid');

            if (! is_scalar($lancamentoItemUuid) || trim((string) $lancamentoItemUuid) === '') {
                return;
            }

            $item = DB::table('lancamento.lancamento_item as li')
                ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
                ->where('li.uuid', $lancamentoItemUuid)
                ->select(['li.uuid', 'li.lancamento_status', 'td.nome as tipo_documento_nome', 'td.sigla as tipo_documento_sigla'])
                ->first();

            if (! $item) {
                $validator->errors()->add('lancamento_item_uuid', 'O lancamento informado nao existe.');
                return;
            }

            $isSaldo = $this->isSaldoDocument($item->tipo_documento_nome, $item->tipo_documento_sigla);
            $pesoChegada = $this->input('peso_chegada');

            if ($isSaldo && ($pesoChegada === null || $pesoChegada === '')) {
                $validator->errors()->add('peso_chegada', 'O peso de chegada e obrigatorio quando o tipo do documento e saldo.');
            }

            if (! $isSaldo && $pesoChegada !== null && $pesoChegada !== '') {
                $validator->errors()->add('peso_chegada', 'Peso de chegada so e permitido quando o tipo do documento e saldo.');
            }

            $hasOperacao = DB::table('lancamento.operacoes')
                ->where('lancamento_item_uuid', $lancamentoItemUuid)
                ->exists();

            if (in_array((string) $item->lancamento_status, ['A', 'C'], true) || $hasOperacao) {
                $validator->errors()->add('lancamento_item_uuid', 'Esse lancamento ja foi consumido.');
            }
        });
    }

    private function isSaldoDocument(?string $nome, ?string $sigla): bool
    {
        return strtoupper(trim((string) $nome)) === 'SALDO'
            || strtoupper(trim((string) $sigla)) === 'SD';
    }
}
