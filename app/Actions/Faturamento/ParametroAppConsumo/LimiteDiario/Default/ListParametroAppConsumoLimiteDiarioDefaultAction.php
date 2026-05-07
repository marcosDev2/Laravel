<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default;

use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioDefaultRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListParametroAppConsumoLimiteDiarioDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioDefaultRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginate($params, $perPage);
    }
}
