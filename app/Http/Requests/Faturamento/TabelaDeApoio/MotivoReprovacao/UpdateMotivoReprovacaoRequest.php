<?php

namespace App\Http\Requests\Faturamento\TabelaDeApoio\MotivoReprovacao;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMotivoReprovacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descricao' => 'required|string|max:255',
            'ativo' => 'sometimes|boolean',
        ];
    }
}
