<?php

namespace App\Actions\Lancamento\IntegracaoAcesso;

use App\Repositories\Lancamento\IntegracaoAcessoRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListIntegracaoAcessoAction
{
    use FormatsIntegracaoAcesso;

    public function __construct(
        private readonly IntegracaoAcessoRepository $repository,
    ) {
    }

    public function execute(array $filters): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $paginator = $this->repository->paginate($filters, $perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn ($acesso) => $this->formatAcesso($acesso)
            )
        );

        return $paginator;
    }
}
