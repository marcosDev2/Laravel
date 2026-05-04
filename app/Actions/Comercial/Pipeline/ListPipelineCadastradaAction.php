<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListPipelineCadastradaAction
{
    public function __construct(private readonly PipelineRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $paginator = $this->repository->paginateCadastradas($perPage);

        $paginator->setCollection(new Collection(array_map(
            fn ($pipeline) => [
                'pipeline_uuid' => $pipeline->uuid,
                'pessoa_uuid' => $pipeline->pessoa_uuid,
                'nome' => $pipeline->pessoa?->nome,
                'cpf_cnpj' => $pipeline->pessoa?->cpf_cnpj,
                'tipo_empresa' => $this->resolveTipoEmpresa($pipeline),
                'motivo_fechamento' => $pipeline->analiseCredito?->parecerAltaDirecao?->parecer === 'REPROVADO'
                    ? $pipeline->analiseCredito?->parecerAltaDirecao?->motivoReprovacao?->nome
                    : null,
            ],
            $paginator->items()
        )));

        return $paginator;
    }

    private function resolveTipoEmpresa($pipeline): ?string
    {
        if ($pipeline->pessoa?->transportadora) {
            return 'T';
        }

        if ($pipeline->pessoa?->posto) {
            return 'P';
        }

        return null;
    }
}
