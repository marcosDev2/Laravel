<?php

namespace App\Actions\Comercial\TabelaDeApoio\ConsultorVenda;

use App\Repositories\Comercial\ConsultorVendaRepository;
use Illuminate\Support\Facades\DB;

class DeleteConsultorVendaAction
{
    public function __construct(private readonly ConsultorVendaRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $consultorVenda = $this->repository->findByUuidOrFail($uuid);

        DB::transaction(fn () => $this->repository->delete($consultorVenda));
    }
}
