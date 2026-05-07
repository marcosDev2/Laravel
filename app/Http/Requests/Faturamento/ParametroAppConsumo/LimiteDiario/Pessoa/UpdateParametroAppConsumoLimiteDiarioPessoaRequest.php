<?php

namespace App\Http\Requests\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa;

use App\Enums\OrigemParametroAppConsumo;
use App\Enums\TipoParceiroAppConsumo;
use App\Http\Requests\Faturamento\ParametroAppConsumo\Concerns\NormalizesParametroAppConsumoInput;
use App\Models\Crm\Pessoa;
use App\Models\Faturamento\ParametroAppConsumoLimiteDiarioDefault;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParametroAppConsumoLimiteDiarioPessoaRequest extends FormRequest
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
        $origens = collect(OrigemParametroAppConsumo::cases())->map(fn (OrigemParametroAppConsumo $case) => $case->value)->all();

        return [
            'pessoa_uuid' => [
                'sometimes',
                'required',
                'uuid',
                Rule::exists(Pessoa::class, 'uuid')->whereNull('deleted_at'),
            ],
            'tipo_parceiro' => ['sometimes', 'required', Rule::in($tiposParceiro)],
            'max_consumos_dia' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'origem' => ['sometimes', 'nullable', Rule::in($origens)],
            'parametro_app_consumo_limite_diario_default_uuid' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists(ParametroAppConsumoLimiteDiarioDefault::class, 'uuid'),
            ],
        ];
    }
}
