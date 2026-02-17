<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Repositories\Controladoria\FinanceiroCategoriaRepository;

class DeleteFinanceiroCategoriaAction
{
    public function __construct(private FinanceiroCategoriaRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $this->repository->deleteByUuid($uuid);
    }
}
