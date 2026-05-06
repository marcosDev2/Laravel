<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Pessoa;

use App\Repositories\Faturamento\ParametroAppConsumoPessoaRepository;
use Illuminate\Support\Facades\DB;

class UpdateParametroAppConsumoPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoPessoaRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $model = $this->repository->findByUuidOrFail($uuid);

        $updated = DB::transaction(function () use ($model, $data) {
            $pessoaUuid = (string) ($data['pessoa_uuid'] ?? $model->pessoa_uuid);
            $produtoUuid = (string) ($data['produto_servicos_uuid'] ?? $model->produto_servicos_uuid);

            $this->repository->deactivateActiveByPessoaAndProduto(
                $pessoaUuid,
                $produtoUuid,
                $model->uuid,
            );

            return $this->repository->update($model, $data);
        });

        return ['data' => $updated];
    }
}
