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

    public function execute(array $params = []): LengthAwarePaginator
    {
        $pessoaUuid = trim((string) ($params['pessoa_uuid'] ?? ''));
        $paginator = $this->repo->paginate($params);
        $collection = $paginator->getCollection()->map(
            fn (OperacaoPadrao $op) => $this->transform($op, $pessoaUuid !== '' ? $pessoaUuid : null)
        );
        $paginator->setCollection(new Collection($collection->values()->all()));
        return $paginator;
    }

    private function transform(OperacaoPadrao $op, ?string $pessoaUuid = null): array
    {
        $primeiroVinculo = $pessoaUuid === null
            ? $op->empresas->first()
            : $op->empresas->first(
                fn ($vinculo) => (string) ($vinculo->empresa?->pessoa_uuid ?? '') === $pessoaUuid
            );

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
