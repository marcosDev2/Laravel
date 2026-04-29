<?php

namespace App\Http\Requests\Shared\MobileUploadSession;

use Illuminate\Foundation\Http\FormRequest;

class UploadMobileUploadSessionFilesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file'],
        ];
    }
}
