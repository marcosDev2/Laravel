<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Models\Crm\Empresa;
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

        $item->loadMissing('empresaCentroDeCustos.empresa.pessoa');
        $empresasAtivas = $item->empresaCentroDeCustos
            ->filter(fn ($pivot) => $pivot->ativo && $pivot->empresa);

        return [
            'data' => [
                'uuid' => $item->uuid,
                'uuid_pessoas' => $empresasAtivas
                    ->map(fn ($pivot) => $pivot->uuid_pessoa ?: $pivot->empresa->pessoa_uuid)
                    ->values()
                    ->all(),
                'empresa_nomes' => $empresasAtivas
                    ->map(fn ($pivot) => $this->resolveEmpresaNome($pivot->empresa))
                    ->filter()
                    ->values()
                    ->all(),
                'descricao' => $item->descricao,
                'ativo' => (bool) $item->ativo,
            ]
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
