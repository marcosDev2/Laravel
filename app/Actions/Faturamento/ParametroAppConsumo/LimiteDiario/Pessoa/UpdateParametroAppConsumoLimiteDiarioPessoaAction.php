<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa;

use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioPessoaRepository;
use Illuminate\Support\Facades\DB;

class UpdateParametroAppConsumoLimiteDiarioPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioPessoaRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $model = $this->repository->findByUuidOrFail($uuid);

        $updated = DB::transaction(function () use ($model, $data) {
            $pessoaUuid = (string) ($data['pessoa_uuid'] ?? $model->pessoa_uuid);
            $tipoParceiro = (string) ($data['tipo_parceiro'] ?? $model->tipo_parceiro->value);

            $this->repository->deactivateActiveByPessoa($pessoaUuid, $tipoParceiro, $model->uuid);

            return $this->repository->update($model, $data);
        });

        return ['data' => $updated];
    }
}
