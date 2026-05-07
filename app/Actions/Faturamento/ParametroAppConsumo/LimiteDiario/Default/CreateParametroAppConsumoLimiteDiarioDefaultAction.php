<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default;

use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioDefaultRepository;
use Illuminate\Support\Facades\DB;

class CreateParametroAppConsumoLimiteDiarioDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioDefaultRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $created = DB::transaction(function () use ($data) {
            $this->repository->deactivateActiveByTipoParceiro($data['tipo_parceiro']);

            return $this->repository->create([
                ...$data,
                'ativo' => true,
            ]);
        });

        return ['data' => $created];
    }
}
