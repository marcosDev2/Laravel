<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Default;

use App\Repositories\Faturamento\ParametroAppConsumoDefaultRepository;
use Illuminate\Support\Facades\DB;

class CreateParametroAppConsumoDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoDefaultRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $created = DB::transaction(function () use ($data) {
            $this->repository->deactivateActiveByTipoParceiroAndProduto(
                $data['tipo_parceiro'],
                $data['produto_servicos_uuid'],
            );

            return $this->repository->create([
                ...$data,
                'ativo' => true,
            ]);
        });

        return ['data' => $created];
    }
}
