<?php

namespace App\Http\Requests\Controladoria\OperacaoPadrao;

use Illuminate\Foundation\Http\FormRequest;

class ReplicarOperacaoPadraoEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid_pessoa_base' => ['required', 'uuid', 'different:uuid_pessoa_destino'],
            'uuid_pessoa_destino' => ['required', 'uuid', 'different:uuid_pessoa_base'],
        ];
    }
}
