<?php

namespace App\Actions\Comercial\TabelaDeApoio\TipoFaturamento;

use App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\Concerns\FormatsTipoFaturamento;
use App\Repositories\Comercial\TipoFaturamentoRepository;

class ShowTipoFaturamentoAction
{
    use FormatsTipoFaturamento;

    public function __construct(private readonly TipoFaturamentoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->formatTipoFaturamento($this->repository->findByUuidOrFail($uuid))];
    }
}
