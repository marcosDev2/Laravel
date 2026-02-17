<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Enums\HistoricoTipo;
use App\Repositories\Controladoria\FinanceiroCategoriaRepository;

class ListFinanceiroCategoriaAction
{
    public function __construct(private FinanceiroCategoriaRepository $repository)
    {
    }

    public function execute(array $params = [])
    {
        $perPage = $params['per_page'] ?? 15;
        $paginator = $this->repository->paginate($params, $perPage);

        // expose label attribute expected by consumers
        $paginator->getCollection()->transform(function ($categoria) {
            $tipoEnum = $categoria->tipo instanceof HistoricoTipo
                ? $categoria->tipo
                : (is_null($categoria->tipo) ? null : HistoricoTipo::tryFrom((int) $categoria->tipo));
            $categoria->setAttribute('tipo_label', $tipoEnum?->label());

            $historico = $categoria->historico;
            if ($historico) {
                $historicoTipoEnum = $historico->tipo instanceof HistoricoTipo
                    ? $historico->tipo
                    : (is_null($historico->tipo) ? null : HistoricoTipo::tryFrom((int) $historico->tipo));

                $categoria->setAttribute('historico', [
                    'uuid' => $historico->uuid,
                    'descricao' => $historico->descricao,
                    'tipo' => $historicoTipoEnum?->value,
                    'tipo_label' => $historicoTipoEnum?->label(),
                ]);
            } else {
                $categoria->setAttribute('historico', null);
            }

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

}
