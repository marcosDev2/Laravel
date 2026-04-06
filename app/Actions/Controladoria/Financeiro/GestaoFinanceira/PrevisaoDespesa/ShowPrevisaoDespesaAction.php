<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\PrevisaoDespesa;

use App\Enums\PrevisaoDespesaCompetenciaStatus;
use App\Enums\PrevisaoDespesaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesa;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\PrevisaoDespesaCompetencia;
use App\Repositories\Controladoria\Financeiro\PrevisaoDespesaRepository;

class ShowPrevisaoDespesaAction
{
    private const DEFAULT_RELATIONS = [
        'competencias',
    ];

    public function __construct(private readonly PrevisaoDespesaRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $previsao = $this->repository->findByUuidOrFail($uuid, self::DEFAULT_RELATIONS);

        return [
            'data' => $this->transform($previsao),
        ];
    }

    private function transform(PrevisaoDespesa $previsao): array
    {
        return [
            'uuid' => $previsao->uuid,
            'pessoa_uuid' => $previsao->pessoa_uuid,
            'empresa_uuid' => $previsao->empresa_uuid,
            'historico_uuid' => $previsao->historico_uuid,
            'categoria_financeira_uuid' => $previsao->categoria_financeira_uuid,
            'centro_custo_uuid' => $previsao->centro_custo_uuid,
            'conta_fluxo_uuid' => $previsao->conta_fluxo_uuid,
            'status_fatura_personalizado_uuid' => $previsao->status_fatura_personalizado_uuid,
            'descricao' => $previsao->descricao,
            'documento' => $previsao->documento,
            'serie' => $previsao->serie,
            'observacao' => $previsao->observacao,
            'data_inicial_vencimento' => $previsao->data_inicial_vencimento?->toDateString(),
            'tempo_indefinido' => (bool) $previsao->tempo_indefinido,
            'quantidade_meses' => (int) $previsao->quantidade_meses,
            'valor_previsto' => round((float) $previsao->valor_previsto, 2),
            'status' => $this->resolveStatus($previsao->status),
            'created_at' => $previsao->created_at,
            'updated_at' => $previsao->updated_at,
            'competencias' => $previsao->competencias
                ->map(fn (PrevisaoDespesaCompetencia $competencia) => $this->transformCompetencia($competencia))
                ->values()
                ->all(),
        ];
    }

    private function transformCompetencia(PrevisaoDespesaCompetencia $competencia): array
    {
        return [
            'uuid' => $competencia->uuid,
            'referencia' => $competencia->referencia,
            'data_vencimento' => $competencia->data_vencimento?->toDateString(),
            'valor_previsto' => round((float) $competencia->valor_previsto, 2),
            'status' => $this->resolveCompetenciaStatus($competencia->status),
            'efetivada_em' => $competencia->efetivada_em,
            'data_emissao_efetivada' => $competencia->data_emissao_efetivada?->toDateString(),
            'valor_efetivado' => $competencia->valor_efetivado !== null
                ? round((float) $competencia->valor_efetivado, 2)
                : null,
            'financeiro_fatura_uuid' => $competencia->financeiro_fatura_uuid,
        ];
    }

    private function resolveStatus(PrevisaoDespesaStatus|string|null $status): ?string
    {
        if ($status instanceof PrevisaoDespesaStatus) {
            return $status->value;
        }

        return is_string($status) ? $status : null;
    }

    private function resolveCompetenciaStatus(PrevisaoDespesaCompetenciaStatus|string|null $status): ?string
    {
        if ($status instanceof PrevisaoDespesaCompetenciaStatus) {
            return $status->value;
        }

        return is_string($status) ? $status : null;
    }
}
