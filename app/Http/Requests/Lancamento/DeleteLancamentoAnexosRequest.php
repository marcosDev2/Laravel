<?php

namespace App\Http\Requests\Lancamento;

use App\Enums\LancamentoStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class DeleteLancamentoAnexosRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $lancamentoItemUuid = $this->route('uuid');

        if (is_string($lancamentoItemUuid) && trim($lancamentoItemUuid) !== '') {
            $this->merge(['lancamento_item_uuid' => $lancamentoItemUuid]);
        }

        if ($this->has('nome_original') && is_string($this->input('nome_original'))) {
            $this->merge(['nome_original' => trim((string) $this->input('nome_original'))]);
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
            'nome_original' => ['required', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $lancamentoItemUuid = $this->input('lancamento_item_uuid');

            if (! is_scalar($lancamentoItemUuid) || trim((string) $lancamentoItemUuid) === '') {
                return;
            }

            $item = DB::table('lancamento.lancamento_item')
                ->select(['uuid', 'lancamento_status'])
                ->where('uuid', $lancamentoItemUuid)
                ->first();

            if (! $item) {
                return;
            }

            if (! LancamentoStatus::canAttachFiles((string) $item->lancamento_status)) {
                $validator->errors()->add('lancamento_item_uuid', 'So e permitido excluir anexos de lancamentos com status Lancado, Reprovado ou Pendente em anexo.');
            }
        });
    }
}
