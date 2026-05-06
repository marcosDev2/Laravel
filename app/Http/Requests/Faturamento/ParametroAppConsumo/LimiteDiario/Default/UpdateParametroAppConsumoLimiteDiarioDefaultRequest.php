<?php

namespace App\Http\Requests\Faturamento\ParametroAppConsumo\LimiteDiario\Default;

use App\Enums\TipoParceiroAppConsumo;
use App\Http\Requests\Faturamento\ParametroAppConsumo\Concerns\NormalizesParametroAppConsumoInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParametroAppConsumoLimiteDiarioDefaultRequest extends FormRequest
{
    use NormalizesParametroAppConsumoInput;

    protected function prepareForValidation(): void
    {
        $this->normalizeParametroAppConsumoInput();
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tiposParceiro = collect(TipoParceiroAppConsumo::cases())->map(fn (TipoParceiroAppConsumo $case) => $case->value)->all();

        return [
            'tipo_parceiro' => ['sometimes', 'required', Rule::in($tiposParceiro)],
            'max_consumos_dia' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
