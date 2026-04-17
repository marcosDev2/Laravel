<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Models\Controladoria\Financeiro\StatusFaturaPersonalizado;
use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePrevisaoDespesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pessoa_uuid' => ['required', 'uuid'],
            'historico_uuid' => ['required', 'uuid'],
            'categoria_financeira_uuid' => ['required', 'uuid'],
            'centro_custo_uuid' => ['required', 'uuid'],
            'conta_fluxo_uuid' => ['required', 'uuid'],
            'uuid_pessoa' => ['sometimes', 'uuid', new ExistsEmpresaPessoaUuid()],
            'status_fatura_personalizado_uuid' => [
                'nullable',
                'uuid',
                Rule::exists(StatusFaturaPersonalizado::class, 'uuid'),
            ],
            'descricao' => ['nullable', 'string'],
            'documento' => ['prohibited'],
            'serie' => ['prohibited'],
            'observacao' => ['nullable', 'string'],
            'data_inicial_vencimento' => ['required', 'date'],
            'tempo_indefinido' => ['sometimes', 'boolean'],
            'quantidade_meses' => [
                Rule::requiredIf(!$this->boolean('tempo_indefinido')),
                'nullable',
                'integer',
                'min:1',
            ],
            'valor_previsto' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'documento.prohibited' => 'O documento deve ser informado apenas na efetivacao.',
            'serie.prohibited' => 'A serie deve ser informada apenas na efetivacao.',
        ];
    }
}
