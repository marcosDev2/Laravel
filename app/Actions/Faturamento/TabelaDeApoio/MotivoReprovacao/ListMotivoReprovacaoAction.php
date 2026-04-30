<?php

namespace App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao;

use App\Repositories\Faturamento\MotivoReprovacaoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListMotivoReprovacaoAction
{
    public function __construct(private readonly MotivoReprovacaoRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);

        return $this->repository->paginate($params, $perPage);
    }
}
