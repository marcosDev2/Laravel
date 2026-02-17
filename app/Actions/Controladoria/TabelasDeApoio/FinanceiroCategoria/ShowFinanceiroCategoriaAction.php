<?php

namespace App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria;

use App\Enums\HistoricoTipo;
use App\Repositories\Controladoria\FinanceiroCategoriaRepository;


class ShowFinanceiroCategoriaAction
{
    public function __construct(private FinanceiroCategoriaRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $item = $this->repository->findByUuidWithHistorico($uuid);

        $tipoEnum = $item->tipo instanceof HistoricoTipo
            ? $item->tipo
            : (is_null($item->tipo) ? null : HistoricoTipo::tryFrom((int) $item->tipo));

        $historico = $item->historico;
        $historicoPayload = null;
        if ($historico) {
            $historicoTipoEnum = $historico->tipo instanceof HistoricoTipo
                ? $historico->tipo
                : (is_null($historico->tipo) ? null : HistoricoTipo::tryFrom((int) $historico->tipo));

            $historicoPayload = [
                'uuid' => $historico->uuid,
                'descricao' => $historico->descricao,
                'tipo' => $historicoTipoEnum?->value,
                'tipo_label' => $historicoTipoEnum?->label(),
            ];
        }

        return [
            'data' => [
                'id' => $item->id,
                'uuid' => $item->uuid,
                'descricao' => $item->descricao,
                'tipo' => $tipoEnum?->value,
                'tipo_label' => $tipoEnum?->label(),
                'historico_uuid' => $item->historico_uuid,
                'historico' => $historicoPayload,
                'ativo' => (bool) $item->ativo,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ];
    }
}
