<?php

namespace App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao;

use App\Repositories\Comercial\ResponsavelAltaDirecaoRepository;
use Illuminate\Support\Facades\DB;

class DeleteResponsavelAltaDirecaoAction
{
    public function __construct(private readonly ResponsavelAltaDirecaoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $responsavelAltaDirecao = $this->repository->findByUuidOrFail($uuid);

        DB::transaction(fn () => $this->repository->delete($responsavelAltaDirecao));
    }
}
