<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\FormatsLancamento;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListLancamentoAction
{
    use FormatsLancamento;

    public function __construct(private LancamentoRepository $repository)
    {
    }

    public function execute(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $paginator = $this->repository->paginate($filters, $perPage);

        $paginator->getCollection()->transform(function ($lancamento) {
            return $this->formatLancamento($lancamento);
        });

        return $paginator;
    }
}
