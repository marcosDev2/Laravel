<?php

namespace App\Http\Requests\Controladoria\CentroDeCusto;

use App\Support\Concerns\HandlesEmpresaUuidInput;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCentroDeCustoRequest extends FormRequest
{
    use HandlesEmpresaUuidInput;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $input = $this->all();

        foreach ($this->empresaUuidKeys() as $key) {
            if (array_key_exists($key, $input)) {
                $this->merge([
                    'empresa_uuids' => $this->normalizeEmpresaUuidsValue($input[$key]),
                ]);
                break;
            }
        }
    }

    public function rules(): array
    {
        return [
            'empresa_uuids' => ['sometimes', 'array'],
            'empresa_uuids.*' => ['uuid'],
            'descricao' => ['sometimes', 'string'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }
}
