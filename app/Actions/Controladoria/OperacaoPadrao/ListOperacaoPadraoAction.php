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
        $uuidPessoa = trim((string) ($params['uuid_pessoa'] ?? ''));
        $paginator = $this->repo->paginate($params);
        $collection = $paginator->getCollection()->map(
            fn (OperacaoPadrao $op) => $this->transform($op, $uuidPessoa !== '' ? $uuidPessoa : null)
        );
        $paginator->setCollection(new Collection($collection->values()->all()));
        return $paginator;
    }

    private function transform(OperacaoPadrao $op, ?string $uuidPessoa = null): array
    {
        $primeiroVinculo = $uuidPessoa === null
            ? $op->empresas->first()
            : $op->empresas->first(
                fn ($vinculo) => (string) ($vinculo->uuid_pessoa ?? $vinculo->empresa?->pessoa_uuid ?? '') === $uuidPessoa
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
