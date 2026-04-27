<?php

namespace App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\HistoricoTipo;
use App\Models\Controladoria\Financeiro\StatusFaturaPersonalizado;
use App\Rules\Crm\ExistsEmpresaPessoaUuid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;

class StoreFinanceiroFaturaRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!$this->has('body')) {
            return;
        }

        $body = $this->input('body');

        if (is_string($body)) {
            $body = trim($body);

            if ($body === '') {
                return;
            }

            $decoded = json_decode($body, true);

            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                throw ValidationException::withMessages([
                    'body' => 'Campo body precisa ser um JSON válido quando enviado como multipart.',
                ]);
            }

            $this->merge($decoded);
            return;
        }

        if (is_array($body)) {
            $this->merge($body);
        }
    }

    public function rules()
    {
        return [
            'pessoa_uuid' => 'uuid',
            'documento' => 'nullable|string|max:255',
            'serie' => 'nullable|string|max:255',
            'data_emissao' => 'required|date',
            'data_lancamento' => 'required|date',
            'parcelas' => 'required|array|min:1',
            'parcelas.*.data_vencimento' => 'required|date',
            'parcelas.*.valor' => 'required|numeric|min:0',
            'parcelas.*.observacao' => 'nullable|string',
            'anotacoes' => 'sometimes|array',
            'anotacoes.*.anotacao' => 'nullable|string',
            'anotacoes.*.usuario_anotacao' => 'nullable|string',
            'historico_uuid' => ['uuid'],
            'tipo' => [
                Rule::requiredIf(fn () => filter_var($this->input('adiantamento'), FILTER_VALIDATE_BOOLEAN)),
                'nullable',
                new Enum(HistoricoTipo::class),
            ],
            'adiantamento' => ['sometimes', 'boolean'],
            'centro_custo_uuid' => ['uuid'],
            'conta_fluxo_uuid' => ['uuid'],
            'categoria_financeira_uuid' => ['uuid'],
            'uuid_pessoa' => ['uuid', new ExistsEmpresaPessoaUuid()],
            'status_fatura_personalizado_uuid' => [
                'nullable',
                'uuid',
                Rule::exists(StatusFaturaPersonalizado::class, 'uuid'),
            ],
        ];
    }
}
