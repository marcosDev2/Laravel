<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Models\Controladoria\CentroDeCusto;
use App\Models\Pessoa\Empresa;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListCentroDeCustoAction
{
    public function __construct(
        private CentroDeCustoRepository $repo,
        private EmpresaRepository $empresaRepo
    ) {
    }

    public function execute(int $perPage = 15): LengthAwarePaginator
    {
        $paginator = $this->repo->paginate($perPage);

        $mapped = $paginator->getCollection()->map(fn (CentroDeCusto $c) => $this->transform($c));
        $paginator->setCollection(new Collection($mapped->values()->all()));

        return $paginator;
    }

    private function transform(CentroDeCusto $c): array
    {
        return [
            'uuid' => $c->uuid,
            'nome_empresa' => $this->resolveEmpresaNome($c->empresa),
            'descricao' => $c->descricao,
            'ativo' => (bool) $c->ativo,
        ];
    }

    private function resolveEmpresaNome(?Empresa $empresa): ?string
    {
        if (!$empresa) {
            return null;
        }

        return $empresa->nome
            ?? $empresa->nome_fantasia
            ?? $empresa->razao_social
            ?? $empresa->uuid;
    }
}
