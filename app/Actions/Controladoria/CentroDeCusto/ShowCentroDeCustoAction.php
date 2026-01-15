<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Repositories\Controladoria\CentroDeCustoRepository;
use DomainException;

class ShowCentroDeCustoAction
{
    public function __construct(private CentroDeCustoRepository $repo)
    {
    }

    public function execute(string $uuid): array
    {
        $item = $this->repo->findByUuid($uuid);
        if (!$item) {
            throw new DomainException('Centro de custo não encontrado.');
        }

        return [
            'data' => [
                'uuid' => $item->uuid,
                'empresa_id' => $item->empresa_id,
                'descricao' => $item->descricao,
                'ativo' => (bool) $item->ativo,
            ]
        ];
    }
}
