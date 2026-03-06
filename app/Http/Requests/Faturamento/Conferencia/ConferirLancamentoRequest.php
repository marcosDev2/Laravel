<?php

namespace App\Http\Requests\Faturamento\Conferencia;

use App\Enums\LancamentoStatus;
use App\Models\Faturamento\TabelaDeApoio\MotivoReprovacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConferirLancamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lancamento_status' => [
                'required',
                'string',
                Rule::in([
                    LancamentoStatus::APROVADO->value,
                    LancamentoStatus::REPROVADO->value,
                ]),
            ],
            'motivo_reprovacao_uuid' => [
                Rule::requiredIf(fn () => $this->input('lancamento_status') === LancamentoStatus::REPROVADO->value),
                'nullable',
                'uuid',
                Rule::exists(MotivoReprovacao::class, 'uuid'),
            ],
        ];
    }
}
