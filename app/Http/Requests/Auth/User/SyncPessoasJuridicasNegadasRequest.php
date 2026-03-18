<?php

namespace App\Http\Requests\Auth\User;

use App\Services\Auth\UserEmpresarialScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SyncPessoasJuridicasNegadasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuids' => ['present', 'array'],
            'pessoa_uuids.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists(config('database.default') . '.crm.pessoa', 'uuid')->where(
                    fn($query) => $query
                        ->where('pf_pj', 'PJ')
                        ->where('ativo', true)
                        ->whereNull('deleted_at')
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pessoa_uuids.present' => 'É necessário informar o campo de pessoas jurídicas.',
            'pessoa_uuids.array' => 'As pessoas jurídicas devem ser um array.',
            'pessoa_uuids.*.uuid' => 'Cada pessoa deve ser um UUID válido.',
            'pessoa_uuids.*.distinct' => 'Não é permitido repetir pessoa jurídica.',
            'pessoa_uuids.*.exists' => 'A pessoa jurídica informada não existe ou está indisponível.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $invalidPessoaUuids = app(UserEmpresarialScopeService::class)
                ->invalidPessoaUuidsForUser(
                    $this->route('id'),
                    array_values(array_unique($this->input('pessoa_uuids', [])))
                );

            if ($invalidPessoaUuids !== []) {
                $validator->errors()->add(
                    'pessoa_uuids',
                    'As pessoas jurídicas negadas devem estar dentro do alcance empresarial do usuário.'
                );
            }
        });
    }
}
