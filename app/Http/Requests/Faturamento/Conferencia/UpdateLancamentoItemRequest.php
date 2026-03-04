<?php

namespace App\Http\Requests\Faturamento\Conferencia;

use App\Models\Faturamento\TabelaDeApoio\TipoDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLancamentoItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transportadora_uuid' => ['sometimes', 'nullable', 'uuid', Rule::exists('empresa', 'uuid')],
            'numero_doc' => ['sometimes', 'string', 'max:120'],
            'peso_chegada' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'valor' => ['sometimes', 'numeric', 'min:0'],
            'tipo_documento_uuid' => ['prohibited'],
            'produto_uuid' => ['prohibited'],
        ];
    }
}
