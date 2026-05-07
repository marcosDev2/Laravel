<?php

namespace App\Repositories\Faturamento;

use App\Enums\TipoParceiroAppConsumo;
use App\Models\Faturamento\ParametroAppConsumoLimiteDiarioDefault;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ParametroAppConsumoLimiteDiarioDefaultRepository
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        return ParametroAppConsumoLimiteDiarioDefault::query()
            ->when($filters['tipo_parceiro'] ?? null, fn ($query, $tipoParceiro) => $query->where('tipo_parceiro', $tipoParceiro))
            ->when(array_key_exists('ativo', $filters), fn ($query) => $query->where('ativo', filter_var($filters['ativo'], FILTER_VALIDATE_BOOL)))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): ParametroAppConsumoLimiteDiarioDefault
    {
        return ParametroAppConsumoLimiteDiarioDefault::query()
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findActiveByTipoParceiro(TipoParceiroAppConsumo $tipoParceiro): ?ParametroAppConsumoLimiteDiarioDefault
    {
        return ParametroAppConsumoLimiteDiarioDefault::query()
            ->where('tipo_parceiro', $tipoParceiro->value)
            ->where('ativo', true)
            ->latest('updated_at')
            ->first();
    }

    public function create(array $payload): ParametroAppConsumoLimiteDiarioDefault
    {
        return ParametroAppConsumoLimiteDiarioDefault::query()->create($payload);
    }

    public function deactivateActiveByTipoParceiro(string $tipoParceiro, ?string $ignoreUuid = null): int
    {
        return ParametroAppConsumoLimiteDiarioDefault::query()
            ->where('tipo_parceiro', $tipoParceiro)
            ->where('ativo', true)
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '<>', $ignoreUuid))
            ->update([
                'ativo' => false,
                'updated_at' => now(),
            ]);
    }

    public function update(ParametroAppConsumoLimiteDiarioDefault $model, array $payload): ParametroAppConsumoLimiteDiarioDefault
    {
        $model->fill($payload);
        $model->save();

        return $model->refresh();
    }
}
