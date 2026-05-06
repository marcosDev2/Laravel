<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Pessoa;

use App\Repositories\Faturamento\ParametroAppConsumoPessoaRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListParametroAppConsumoPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoPessoaRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginate($params, $perPage);
    }
}
