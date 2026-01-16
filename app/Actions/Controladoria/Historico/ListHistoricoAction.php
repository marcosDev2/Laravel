<?php

namespace App\Actions\Controladoria\Historico;

use App\Models\Controladoria\Historico;
use App\Models\Pessoa\Empresa;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use DomainException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListHistoricoAction
{
    public function __construct(
        private HistoricoRepository $repo,
        private EmpresaRepository $empresaRepo
    ) {
    }

    /**
     * @param string|array|null $empresaUuid single uuid, comma-separated string, or array of uuids
     */
    public function execute($empresaUuid = null, int $perPage = 15): LengthAwarePaginator
    {
        // Normalize uuids
        $uuids = null;
        if ($empresaUuid) {
            if (is_array($empresaUuid)) {
                $uuids = $empresaUuid;
            } elseif (is_string($empresaUuid) && str_contains($empresaUuid, ',')) {
                $uuids = array_filter(array_map('trim', explode(',', $empresaUuid)));
            } else {
                $uuids = [$empresaUuid];
            }
        }

        // Map uuids to empresa IDs
        $empresaIds = null;
        if (!empty($uuids)) {
            $empresaIds = [];
            foreach ($uuids as $uuid) {
                $empresa = $this->empresaRepo->findByUuid($uuid);
                if (!$empresa) {
                    throw new DomainException("Empresa não encontrada: {$uuid}");
                }
                $empresaIds[] = $empresa->id;
            }
        }

        $paginator = $this->repo->paginate($empresaIds, $perPage);

        // Transform items into arrays
        $mapped = $paginator->getCollection()->map(fn (Historico $historico) => $this->transformHistorico($historico));
        $paginator->setCollection(new Collection($mapped->values()->all()));

        return $paginator;
    }

    private function transformHistorico(Historico $historico): array
    {
        // Backwards compatibility: if a singular `empresa` relation was provided (tests or legacy callers),
        // return the legacy shape with `nome_empresa`.
        if ($historico->relationLoaded('empresa')) {
            return [
                'uuid' => $historico->uuid,
                'nome_empresa' => $this->resolveEmpresaNome($historico->getRelation('empresa')),
                'descricao' => $historico->descricao,
                'conta_debito' => $historico->contaDebito?->descricao,
                'conta_credito' => $historico->contaCredito?->descricao,
                'ativo' => (bool) $historico->ativo,
            ];
        }

        return [
            'uuid' => $historico->uuid,
            'empresa_uuids' => $historico->empresas->filter(fn($e) => ($e->pivot->ativo ?? false))->pluck('uuid')->all(),
            'descricao' => $historico->descricao,
            'conta_debito' => $historico->contaDebito?->descricao,
            'conta_credito' => $historico->contaCredito?->descricao,
            'ativo' => (bool) $historico->ativo,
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
