<?php

namespace App\Repositories\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GrupoEmpresarialTipoPessoaPermitidoRepository
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $q = $filters['q'] ?? null;
        $ativo = $filters['ativo'] ?? null;

        $paginator = GrupoEmpresarialTipoPessoaPermitido::query()
            ->withCount('gruposEmpresariais')
            ->when($q, function ($query) use ($q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('tipo', 'ilike', "%{$q}%")
                        ->orWhere('descricao', 'ilike', "%{$q}%")
                        ->orWhere('coluna_validacao', 'ilike', "%{$q}%");
                });
            })
            ->when($ativo !== null, fn($query) => $query->where('ativo', $ativo))
            ->orderBy('tipo')
            ->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn(GrupoEmpresarialTipoPessoaPermitido $tipo) => $this->formatTipo($tipo)
            )
        );

        return $paginator;
    }

    public function findByIdOrFail(string $id): GrupoEmpresarialTipoPessoaPermitido
    {
        return GrupoEmpresarialTipoPessoaPermitido::query()
            ->withCount('gruposEmpresariais')
            ->where('uuid', $id)
            ->firstOrFail();
    }

    public function findFormattedByIdOrFail(string $id): array
    {
        return $this->formatTipo($this->findByIdOrFail($id));
    }

    public function listOptions(): array
    {
        return GrupoEmpresarialTipoPessoaPermitido::query()
            ->where('ativo', true)
            ->orderBy('tipo')
            ->get(['uuid', 'tipo', 'descricao', 'coluna_validacao'])
            ->map(fn(GrupoEmpresarialTipoPessoaPermitido $tipo) => [
                'value' => $tipo->uuid,
                'label' => $tipo->descricao ?: $tipo->tipo,
                'uuid' => $tipo->uuid,
                'tipo' => $tipo->tipo,
                'descricao' => $tipo->descricao,
                'coluna_validacao' => $tipo->coluna_validacao,
            ])
            ->values()
            ->all();
    }

    public function listColunaValidacaoOptions(): array
    {
        return collect(GrupoEmpresarialTipoPessoaPermitido::pessoaBooleanColumns())
            ->map(fn(string $column): array => [
                'value' => $column,
                'label' => $column,
                'coluna_validacao' => $column,
            ])
            ->values()
            ->all();
    }

    private function formatTipo(GrupoEmpresarialTipoPessoaPermitido $tipo): array
    {
        $gruposCount = (int) ($tipo->grupos_empresariais_count ?? 0);

        return [
            'uuid' => $tipo->uuid,
            'tipo' => $tipo->tipo,
            'descricao' => $tipo->descricao,
            'coluna_validacao' => $tipo->coluna_validacao,
            'ativo' => (bool) $tipo->ativo,
            'grupos_empresariais_count' => $gruposCount,
            'em_uso' => $gruposCount > 0,
            'created_at' => $tipo->created_at,
            'updated_at' => $tipo->updated_at,
        ];
    }
}
