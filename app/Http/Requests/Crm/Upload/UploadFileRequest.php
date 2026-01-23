<?php

namespace App\Http\Requests\Crm\Upload;

use Illuminate\Foundation\Http\FormRequest;

class UploadFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'arquivo' => ['required', 'file', 'max:5120'], // 5MB max
            'pasta' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'arquivo.required' => 'O arquivo é obrigatório.',
            'arquivo.file' => 'O campo deve ser um arquivo válido.',
            'arquivo.max' => 'O arquivo não pode ser maior que 5MB.',
            'pasta.string' => 'A pasta deve ser um texto válido.',
            'pasta.max' => 'A pasta não pode ter mais que 255 caracteres.',
        ];
    }
}