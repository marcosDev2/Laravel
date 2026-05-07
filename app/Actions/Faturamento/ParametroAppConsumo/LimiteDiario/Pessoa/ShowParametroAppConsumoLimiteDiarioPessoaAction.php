<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa;

use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioPessoaRepository;

class ShowParametroAppConsumoLimiteDiarioPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioPessoaRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
