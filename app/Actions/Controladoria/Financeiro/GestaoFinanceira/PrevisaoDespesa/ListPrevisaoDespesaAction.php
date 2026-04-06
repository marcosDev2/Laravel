<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Enums\PrevisaoDespesaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesa;
use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListPrevisaoDespesaAction
{
    public function __construct(private readonly PrevisaoDespesaRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $paginator = $this->repository->paginate($params);

        $collection = $paginator->getCollection()->map(function (PrevisaoDespesa $previsao): array {
            return [
                'uuid' => $previsao->uuid,
                'pessoa_uuid' => $previsao->pessoa_uuid,
                'nome_fornecedor' => $this->resolveNomeFornecedor($previsao),
                'empresa_uuid' => $previsao->empresa_uuid,
                'descricao' => $previsao->descricao,
                'status' => $this->resolveStatus($previsao->status),
                'quantidade_meses' => (int) $previsao->quantidade_meses,
                'tempo_indefinido' => $this->isTempoIndefinido($previsao),
                'competencias_pendentes' => (int) ($previsao->competencias_pendentes ?? 0),
                'competencias_efetivadas' => (int) ($previsao->competencias_efetivadas ?? 0),
                'valor_previsto' => round((float) $previsao->valor_previsto, 2),
                'data_inicial_vencimento' => $previsao->data_inicial_vencimento?->toDateString(),
            ];
        });

        $paginator->setCollection($collection);

        return $paginator;
    }

    private function resolveStatus(PrevisaoDespesaStatus|string|null $status): ?string
    {
        if ($status instanceof PrevisaoDespesaStatus) {
            return $status->value;
        }

        return is_string($status) ? $status : null;
    }

    private function resolveNomeFornecedor(PrevisaoDespesa $previsao): ?string
    {
        if (!$previsao->relationLoaded('pessoa')) {
            return null;
        }

        return $previsao->pessoa?->nome;
    }

    private function isTempoIndefinido(PrevisaoDespesa $previsao): bool
    {
        if ($previsao->tempo_indefinido !== null) {
            return (bool) $previsao->tempo_indefinido;
        }

        if ($previsao->quantidade_meses === null) {
            return true;
        }

        return (int) $previsao->quantidade_meses <= 0;
    }
}
