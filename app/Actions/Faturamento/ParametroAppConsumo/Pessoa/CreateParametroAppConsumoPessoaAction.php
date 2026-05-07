<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Pessoa;

use App\Enums\OrigemParametroAppConsumo;
use App\Repositories\Faturamento\ParametroAppConsumoPessoaRepository;
use Illuminate\Support\Facades\DB;

class CreateParametroAppConsumoPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoPessoaRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $created = DB::transaction(function () use ($data) {
            $this->repository->deactivateActiveByPessoaAndProduto(
                $data['pessoa_uuid'],
                $data['produto_servicos_uuid'],
            );

            return $this->repository->create([
                ...$data,
                'origem' => $data['origem'] ?? OrigemParametroAppConsumo::MANUAL->value,
                'ativo' => true,
            ]);
        });

        return ['data' => $created];
    }
}
