<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default;

use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioDefaultRepository;
use Illuminate\Support\Facades\DB;

class UpdateParametroAppConsumoLimiteDiarioDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioDefaultRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $model = $this->repository->findByUuidOrFail($uuid);

        $updated = DB::transaction(function () use ($model, $data) {
            $tipoParceiro = (string) ($data['tipo_parceiro'] ?? $model->tipo_parceiro->value);

            $this->repository->deactivateActiveByTipoParceiro($tipoParceiro, $model->uuid);

            return $this->repository->update($model, $data);
        });

        return ['data' => $updated];
    }
}
