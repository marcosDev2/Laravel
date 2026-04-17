<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Models\Controladoria\CentroDeCusto;
use App\Models\Crm\Empresa;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListCentroDeCustoAction
{
    public function __construct(
        private CentroDeCustoRepository $repo,
    ) {
    }

    public function execute(int $perPage = 15): LengthAwarePaginator
    {
        $paginator = $this->repo->paginate($perPage);

        $collection = $paginator->getCollection();
        $collection->loadMissing('empresaCentroDeCustos.empresa.pessoa');

        $mapped = $collection->map(fn (CentroDeCusto $c) => $this->transform($c));
        $paginator->setCollection(new Collection($mapped->values()->all()));

        return $paginator;
    }

    private function transform(CentroDeCusto $c): array
    {
        $empresasAtivas = $c->empresaCentroDeCustos
            ->filter(fn ($pivot) => $pivot->ativo && $pivot->empresa);

        return [
            'uuid' => $c->uuid,
            'uuid_pessoas' => $empresasAtivas
                ->map(fn ($pivot) => $pivot->uuid_pessoa ?: $pivot->empresa->pessoa_uuid)
                ->values()
                ->all(),
            'empresa_nomes' => $empresasAtivas
                ->map(fn ($pivot) => $this->resolveEmpresaNome($pivot->empresa))
                ->filter()
                ->values()
                ->all(),
            'descricao' => $c->descricao,
            'ativo' => (bool) $c->ativo,
        ];
    }

    private function resolveEmpresaNome(?Empresa $empresa): ?string
    {
        if (!$empresa) {
            return null;
        }

        $pessoaNome = $empresa->relationLoaded('pessoa') ? $empresa->pessoa?->nome : null;

        return $pessoaNome
            ?? $empresa->nome
            ?? $empresa->nome_fantasia
            ?? $empresa->razao_social
            ?? $empresa->uuid;
    }
}
