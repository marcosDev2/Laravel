<?php

namespace App\Http\Requests\Logs;

use Illuminate\Foundation\Http\FormRequest;

class IndexSystemLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'model' => ['nullable', 'string', 'max:255'],
            'table_name' => ['nullable', 'string', 'max:255'],
            'row_uuid' => ['nullable', 'uuid'],
            'operation' => ['nullable', 'string', 'in:create,update,delete,restore'],
            'user_id' => ['nullable', 'integer'],
            'user_name' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'row_uuid.uuid' => 'O UUID do registro deve ser um UUID válido.',
            'operation.in' => 'A operação deve ser: create, update, delete.',
            'date_to.after_or_equal' => 'A data final deve ser maior ou igual à data inicial.',
            'per_page.min' => 'A quantidade por página deve ser no mínimo 1.',
            'per_page.max' => 'A quantidade por página deve ser no máximo 100.',
        ];
    }
}
