<?php

namespace App\Http\Requests\Lancamento\IntegracaoToken;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreIntegracaoTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuid_transportadora' => ['required', 'uuid', Rule::exists('pgsql.crm.transportadora', 'pessoa_uuid')],
            'tms_uuid' => [
                'required',
                'uuid',
                Rule::exists('pgsql.crm.tms', 'uuid')
                    ->where('ativo', true)
                    ->whereNull('deleted_at'),
            ],
            'produto_uuids' => ['required', 'array', 'min:1'],
            'produto_uuids.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists('pgsql.comercial.produto_servicos', 'uuid')
                    ->where('ativo', true)
                    ->whereNull('deleted_at'),
            ],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $transportadoraUuid = $this->input('pessoa_uuid_transportadora');

            if (! is_string($transportadoraUuid) || $transportadoraUuid === '') {
                return;
            }

            $transportadoraAtiva = DB::table('crm.transportadora as transportadora')
                ->join('crm.pessoa as pessoa', 'pessoa.uuid', '=', 'transportadora.pessoa_uuid')
                ->where('transportadora.pessoa_uuid', $transportadoraUuid)
                ->where('pessoa.ativo', true)
                ->exists();

            if (! $transportadoraAtiva) {
                $validator->errors()->add('pessoa_uuid_transportadora', 'A transportadora informada deve estar ativa.');
            }
        });
    }
}
