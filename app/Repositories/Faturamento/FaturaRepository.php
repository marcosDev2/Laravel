<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\Fatura;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class FaturaRepository
{
    private const DEFAULT_RELATIONS = [
        'pessoa.juridica',
        'produtoServico',
        'parametroFatura',
        'planoPagamento',
        'tipoFaturamento',
    ];

    public function create(array $attributes): Fatura
    {
        return Fatura::query()->create($attributes);
    }

    public function update(Fatura $fatura, array $attributes): Fatura
    {
        $fatura->update($attributes);

        return $fatura->refresh();
    }

    public function findByUuidOrFail(string $uuid, array $relations = self::DEFAULT_RELATIONS): Fatura
    {
        return $this->queryWithRelations($relations)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function paginate(array $filters = [], array $relations = self::DEFAULT_RELATIONS): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = $this->queryWithRelations($relations)
            ->withCount('itens')
            ->orderByDesc('data')
            ->latest('created_at');

        if (!empty($filters['pessoa_uuid'])) {
            $query->where('pessoa_uuid', $filters['pessoa_uuid']);
        }

        if (!empty($filters['pessoa'])) {
            $pessoa = trim((string) $filters['pessoa']);

            $query->where(function (Builder $builder) use ($pessoa) {
                $builder->where('pessoa_uuid', $pessoa)
                    ->orWhereHas('pessoa', function (Builder $pessoaQuery) use ($pessoa) {
                        $pessoaQuery->where('nome', 'ilike', '%'.$pessoa.'%')
                            ->orWhereHas('juridica', function (Builder $juridicaQuery) use ($pessoa) {
                                $juridicaQuery->where('nome_fantasia', 'ilike', '%'.$pessoa.'%');
                            });
                    });
            });
        }

        if (!empty($filters['produto_servicos_uuid'])) {
            $query->where('produto_servicos_uuid', $filters['produto_servicos_uuid']);
        }

        if (!empty($filters['serial'])) {
            $query->where('serial', (int) $filters['serial']);
        }

        if (!empty($filters['tipo'])) {
            $query->where('tipo', strtoupper((string) $filters['tipo']));
        }

        if (!empty($filters['tipo_faturamento_uuid'])) {
            $query->where('tipo_faturamento_uuid', $filters['tipo_faturamento_uuid']);
        }

        if (!empty($filters['regra_origem'])) {
            $query->where('regra_origem', strtoupper((string) $filters['regra_origem']));
        }

        if (!empty($filters['status'])) {
            $query->where('status', strtoupper((string) $filters['status']));
        }

        if (array_key_exists('financeiro_integrado', $filters) && $filters['financeiro_integrado'] !== null) {
            $query->where('financeiro_integrado', filter_var($filters['financeiro_integrado'], FILTER_VALIDATE_BOOL));
        }

        if (!empty($filters['data'])) {
            $query->whereDate('data', $filters['data']);
        }

        if (!empty($filters['data_inicio'])) {
            $query->whereDate('data', '>=', $filters['data_inicio']);
        }

        if (!empty($filters['data_fim'])) {
            $query->whereDate('data', '<=', $filters['data_fim']);
        }

        return $query->paginate($perPage);
    }

    public function listForDebug(array $filters = [], array $relations = self::DEFAULT_RELATIONS): Collection
    {
        $query = $this->queryWithRelations($relations)
            ->orderBy('data')
            ->orderBy('created_at');

        if (!empty($filters['pessoa_uuid'])) {
            $query->where('pessoa_uuid', $filters['pessoa_uuid']);
        }

        if (!empty($filters['produto_servicos_uuid'])) {
            $query->where('produto_servicos_uuid', $filters['produto_servicos_uuid']);
        }

        if (!empty($filters['data'])) {
            $query->whereDate('data', $filters['data']);
        }

        return $query->get();
    }

    private function queryWithRelations(array $relations): Builder
    {
        if ($relations === []) {
            return Fatura::query();
        }

        return Fatura::query()->with($relations);
    }
}
