<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Default;

use App\Repositories\Faturamento\ParametroAppConsumoDefaultRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListParametroAppConsumoDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoDefaultRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginate($params, $perPage);
    }
}
