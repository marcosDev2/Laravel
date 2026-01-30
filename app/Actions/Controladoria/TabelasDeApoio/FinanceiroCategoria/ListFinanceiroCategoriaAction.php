<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Enums\HistoricoTipo;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;


class ListFinanceiroCategoriaAction
{
    public function execute(array $params = [])
    {
        $perPage = $params['per_page'] ?? 15;
        $query = FinanceiroCategoria::query();

        $tiposFilter = $this->normalizeTipoFilter($params['tipo'] ?? null);
        if (!empty($tiposFilter)) {
            $query->whereIn('tipo', $tiposFilter);
        }

        $paginator = $query->paginate($perPage);

        // expose label attribute expected by consumers
        $paginator->getCollection()->transform(function (FinanceiroCategoria $categoria) {
            $tipo = $categoria->tipo !== null ? HistoricoTipo::tryFrom((int) $categoria->tipo) : null;
            $categoria->setAttribute('tipo_label', $tipo?->label());

            return $categoria;
        });

        return [
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'from' => $paginator->firstItem(),
                'last_page' => $paginator->lastPage(),
                'path' => $paginator->path(),
                'per_page' => $paginator->perPage(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
        ];
    }

    private function normalizeTipoFilter($raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        $values = is_array($raw)
            ? $raw
            : (str_contains((string) $raw, ',')
                ? array_map('trim', explode(',', (string) $raw))
                : [trim((string) $raw)]);

        $tipos = [];
        foreach ($values as $value) {
            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value === null || $value === '') {
                continue;
            }

            if (is_numeric($value)) {
                $tipos[] = (int) $value;
            }
        }

        return array_values(array_unique($tipos));
    }
}
