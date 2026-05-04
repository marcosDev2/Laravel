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

    public function messages(): array
    {
        return [
            'pessoa_uuid_transportadora.required' => 'Informe a transportadora vinculada a credencial de integracao.',
            'pessoa_uuid_transportadora.uuid' => 'A transportadora informada deve ser um UUID valido.',
            'pessoa_uuid_transportadora.exists' => 'A transportadora informada nao foi encontrada.',
            'tms_uuid.required' => 'Informe o TMS vinculado a credencial de integracao.',
            'tms_uuid.uuid' => 'O TMS informado deve ser um UUID valido.',
            'tms_uuid.exists' => 'O TMS informado nao foi encontrado ou nao esta ativo.',
            'produto_uuids.required' => 'Informe pelo menos um produto para a credencial de integracao.',
            'produto_uuids.array' => 'Os produtos devem ser enviados em formato de lista.',
            'produto_uuids.min' => 'Informe pelo menos um produto para a credencial de integracao.',
            'produto_uuids.*.required' => 'Cada produto informado precisa ter um UUID.',
            'produto_uuids.*.uuid' => 'Cada produto informado deve ser um UUID valido.',
            'produto_uuids.*.distinct' => 'Nao e permitido repetir o mesmo produto na lista.',
            'produto_uuids.*.exists' => 'O produto informado nao foi encontrado ou nao esta ativo.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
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
