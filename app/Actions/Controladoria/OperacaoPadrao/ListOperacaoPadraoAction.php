<?php

namespace App\Actions\Controladoria\OperacaoPadrao;

use App\Models\Controladoria\OperacaoPadrao;
use App\Repositories\Controladoria\OperacaoPadraoRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListOperacaoPadraoAction
{
    public function __construct(private OperacaoPadraoRepository $repo)
    {
    }

    public function execute(int $perPage = 15): LengthAwarePaginator
    {
        $paginator = $this->repo->paginate($perPage);
        $collection = $paginator->getCollection()->map(fn (OperacaoPadrao $op) => $this->transform($op));
        $paginator->setCollection(new Collection($collection->values()->all()));
        return $paginator;
    }

    private function transform(OperacaoPadrao $op): array
    {
        $primeiroVinculo = $op->empresas->first();

        $data = [
            'id' => $op->id,
            'descricao' => $op->descricao,
            'precisa_fluxo' => (bool) $op->precisa_fluxo,
            'historico' => $primeiroVinculo?->historico?->descricao ?? 'N/A',
            'operacao_padrao_uuid' => $op->uuid,
        ];

        if ($primeiroVinculo) {
            $data['operacao_padrao_empresa_uuid'] = $primeiroVinculo->uuid;
        }

        return $data;
    }
}
