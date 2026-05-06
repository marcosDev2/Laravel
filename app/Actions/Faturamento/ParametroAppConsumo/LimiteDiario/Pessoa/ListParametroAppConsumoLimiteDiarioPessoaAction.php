<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa;

use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioPessoaRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListParametroAppConsumoLimiteDiarioPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioPessoaRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginate($params, $perPage);
    }
}
