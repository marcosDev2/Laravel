<?php

namespace App\Http\Requests\Faturamento\Conferencia;

use App\Enums\LancamentoStatus;
use App\Models\Faturamento\TabelaDeApoio\MotivoReprovacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RejectLancamentoRequest extends FormRequest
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
                Rule::in([LancamentoStatus::REPROVADO->value]),
            ],
            'motivo_reprovacao_uuid' => [
                'required',
                'uuid',
                Rule::exists(MotivoReprovacao::class, 'uuid'),
            ],
        ];
    }
}
