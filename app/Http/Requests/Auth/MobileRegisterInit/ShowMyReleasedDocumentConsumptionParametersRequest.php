<?php

namespace App\Http\Requests\Auth\MobileRegisterInit;

use Illuminate\Foundation\Http\FormRequest;

class ShowMyReleasedDocumentConsumptionParametersRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $lancamentoItemUuid = $this->route('lancamento_item_uuid');

        if (is_string($lancamentoItemUuid) && trim($lancamentoItemUuid) !== '') {
            $this->merge(['lancamento_item_uuid' => $lancamentoItemUuid]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lancamento_item_uuid' => ['required', 'uuid'],
        ];
    }
}
