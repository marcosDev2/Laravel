<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Models\Crm\Cliente;
use App\Models\Crm\Fornecedor;
use Illuminate\Support\Collection;

class ListCategoriasFinanceirasPorPessoaAction
{
    public function execute(array $filters): array
    {
        $uuidPessoa = (string) $filters['uuid_pessoa'];
        $tipoVinculo = (string) ($filters['tipo_vinculo'] ?? 'ambos');
        $origensFiltro = $this->resolveOrigensFiltro($filters, $tipoVinculo);
        $tipoCategoria = array_key_exists('tipo', $filters) ? (int) $filters['tipo'] : null;
        $somenteAtivos = array_key_exists('somente_ativos', $filters)
            ? (bool) $filters['somente_ativos']
            : true;

        $vinculos = collect();

        if (in_array('cliente', $origensFiltro, true)) {
            $vinculos = $vinculos->merge($this->buscarVinculosCliente($uuidPessoa, $somenteAtivos));
        }

        if (in_array('fornecedor', $origensFiltro, true)) {
            $vinculos = $vinculos->merge($this->buscarVinculosFornecedor($uuidPessoa, $somenteAtivos));
        }

        if ($vinculos->isEmpty()) {
            return ['data' => []];
        }

        $categoriasUuid = $vinculos
            ->pluck('categoria_uuid')
            ->unique()
            ->values();

        $query = FinanceiroCategoria::query()
            ->whereIn('uuid', $categoriasUuid);

        if ($somenteAtivos) {
            $query->where('ativo', true);
        }

        if ($tipoCategoria !== null) {
            $query->where('tipo', $tipoCategoria);
        }

        $categorias = $query
            ->orderBy('descricao')
            ->get();

        $origensPorCategoria = $vinculos
            ->groupBy('categoria_uuid')
            ->map(fn (Collection $items) => $items->pluck('origem')->unique()->values()->all());

        return [
            'data' => $categorias->map(function (FinanceiroCategoria $categoria) use ($origensPorCategoria) {
                return [
                    'uuid' => $categoria->uuid,
                    'descricao' => $categoria->descricao,
                    'tipo' => $categoria->tipo?->value ?? $categoria->tipo,
                    'ativo' => (bool) $categoria->ativo,
                    'origens' => $origensPorCategoria->get($categoria->uuid, []),
                ];
            })->values()->all(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function resolveOrigensFiltro(array $filters, string $tipoVinculo): array
    {
        if (isset($filters['origens']) && is_array($filters['origens']) && $filters['origens'] !== []) {
            return array_values(array_unique(array_filter(
                array_map(
                    static fn ($origem) => is_string($origem) ? strtolower(trim($origem)) : null,
                    $filters['origens']
                ),
                static fn ($origem) => in_array($origem, ['cliente', 'fornecedor'], true)
            )));
        }

        return match ($tipoVinculo) {
            'cliente' => ['cliente'],
            'fornecedor' => ['fornecedor'],
            default => ['cliente', 'fornecedor'],
        };
    }

    private function buscarVinculosCliente(string $uuidPessoa, bool $somenteAtivos): Collection
    {
        return Cliente::query()
            ->where('pessoa_uuid', $uuidPessoa)
            ->whereNotNull('financeiro_categoria_uuid')
            ->when($somenteAtivos, fn ($query) => $query->where('ativo', true))
            ->pluck('financeiro_categoria_uuid')
            ->map(fn (string $categoriaUuid) => [
                'categoria_uuid' => $categoriaUuid,
                'origem' => 'cliente',
            ]);
    }

    private function buscarVinculosFornecedor(string $uuidPessoa, bool $somenteAtivos): Collection
    {
        return Fornecedor::query()
            ->where('pessoa_uuid', $uuidPessoa)
            ->whereNotNull('financeiro_categoria_uuid')
            ->when($somenteAtivos, fn ($query) => $query->where('ativo', true))
            ->pluck('financeiro_categoria_uuid')
            ->map(fn (string $categoriaUuid) => [
                'categoria_uuid' => $categoriaUuid,
                'origem' => 'fornecedor',
            ]);
    }
}
