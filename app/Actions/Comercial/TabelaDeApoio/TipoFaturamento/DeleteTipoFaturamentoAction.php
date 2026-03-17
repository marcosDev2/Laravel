<?php

namespace App\Actions\Comercial\TabelaDeApoio\TipoFaturamento;

use App\Repositories\Comercial\TipoFaturamentoRepository;
use Illuminate\Support\Facades\DB;

class DeleteTipoFaturamentoAction
{
    public function __construct(private readonly TipoFaturamentoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $tipoFaturamento = $this->repository->findByUuidOrFail($uuid);

        DB::transaction(fn () => $this->repository->delete($tipoFaturamento));
    }
}
