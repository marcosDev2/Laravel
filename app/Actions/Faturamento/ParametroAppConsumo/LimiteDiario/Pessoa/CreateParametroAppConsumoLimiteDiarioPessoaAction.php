<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa;

use App\Enums\OrigemParametroAppConsumo;
use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioPessoaRepository;
use Illuminate\Support\Facades\DB;

class CreateParametroAppConsumoLimiteDiarioPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioPessoaRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $created = DB::transaction(function () use ($data) {
            $this->repository->deactivateActiveByPessoa($data['pessoa_uuid'], $data['tipo_parceiro']);

            return $this->repository->create([
                ...$data,
                'origem' => $data['origem'] ?? OrigemParametroAppConsumo::MANUAL->value,
                'ativo' => true,
            ]);
        });

        return ['data' => $created];
    }
}
