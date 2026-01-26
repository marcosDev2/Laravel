<?php

namespace App\Http\Requests\Controladoria\Financeiro\FinanceiroCategoria;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use App\Enums\HistoricoTipo;

class UpdateFinanceiroCategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descricao' => 'sometimes|string',
            'tipo' => ['sometimes', new Enum(HistoricoTipo::class)],
        ];
    }
}
