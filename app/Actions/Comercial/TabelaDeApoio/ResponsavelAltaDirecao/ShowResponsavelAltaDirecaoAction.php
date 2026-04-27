<?php

namespace App\Actions\Comercial\TabelaDeApoio\ResponsavelAltaDirecao;

use App\Repositories\Comercial\ResponsavelAltaDirecaoRepository;

class ShowResponsavelAltaDirecaoAction
{
    public function __construct(private readonly ResponsavelAltaDirecaoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
