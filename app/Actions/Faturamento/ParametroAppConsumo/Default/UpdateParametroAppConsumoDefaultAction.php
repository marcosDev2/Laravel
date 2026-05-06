<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Default;

use App\Repositories\Faturamento\ParametroAppConsumoDefaultRepository;
use Illuminate\Support\Facades\DB;

class UpdateParametroAppConsumoDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoDefaultRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $model = $this->repository->findByUuidOrFail($uuid);

        $updated = DB::transaction(function () use ($model, $data) {
            $tipoParceiro = (string) ($data['tipo_parceiro'] ?? $model->tipo_parceiro->value);
            $produtoUuid = (string) ($data['produto_servicos_uuid'] ?? $model->produto_servicos_uuid);

            $this->repository->deactivateActiveByTipoParceiroAndProduto(
                $tipoParceiro,
                $produtoUuid,
                $model->uuid,
            );

            return $this->repository->update($model, $data);
        });

        return ['data' => $updated];
    }
}
