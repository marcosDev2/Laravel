<?php

namespace App\Actions\Faturamento\Fatura;

use App\Actions\Faturamento\Fatura\Concerns\FormatsFatura;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamento;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamentoDia;
use App\Models\Faturamento\ParametroFatura;
use App\Repositories\Faturamento\FaturaRepository;
use App\Repositories\Faturamento\ParametroFaturaRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DebugFaturaChecklistAction
{
    use FormatsFatura;

    public function __construct(
        private readonly ParametroFaturaRepository $parametroFaturaRepository,
        private readonly GenerateFaturaAction $generateFaturaAction,
        private readonly FaturaRepository $faturaRepository,
    ) {
    }

    public function execute(array $filters = []): array
    {
        $dataReferencia = Carbon::parse($filters['data_referencia'] ?? now()->toDateString())->startOfDay();
        $parametros = $this->parametroFaturaRepository->listActiveForGeneration($filters);
        $simulacao = $this->generateFaturaAction->execute([
            ...$filters,
            'data_referencia' => $dataReferencia->toDateString(),
            'simular' => true,
        ]);

        $previewsByParametro = collect($simulacao['faturas'] ?? [])
            ->groupBy('parametro_fatura_uuid');

        $faturasPersistidasByParametro = $this->faturaRepository
            ->listForDebug([
                ...$filters,
                'data' => $dataReferencia->toDateString(),
            ])
            ->groupBy('parametro_fatura_uuid');

        $contextos = $parametros
            ->map(function (ParametroFatura $parametro) use ($dataReferencia, $previewsByParametro, $faturasPersistidasByParametro): array {
                $matchedDia = $this->resolveMatchedBillingDay($parametro->tipoFaturamento, $dataReferencia);
                $previews = $previewsByParametro->get($parametro->uuid, collect())->values();
                $faturasPersistidas = $faturasPersistidasByParametro->get($parametro->uuid, collect())->values();

                return [
                    'parametro_fatura_uuid' => $parametro->uuid,
                    'pessoa_uuid' => $parametro->pessoa_uuid,
                    'pessoa_nome' => $this->resolvePessoaNome($parametro->pessoa),
                    'produto_servicos_uuid' => $parametro->produto_servicos_uuid,
                    'produto_servicos_nome' => $parametro->produtoServico?->nome,
                    'tipo_faturamento_uuid' => $parametro->tipo_faturamento_uuid,
                    'tipo_faturamento_nome' => $parametro->tipoFaturamento?->nome,
                    'taxa' => $this->formatDecimal($parametro->taxa),
                    'agenda' => [
                        'agendado' => $matchedDia !== null,
                        'dia_semana_referencia' => $dataReferencia->dayOfWeekIso,
                        'tipo_faturamento_dia_uuid' => $matchedDia?->uuid,
                        'dia' => $matchedDia?->dias,
                        'plano_pagamento_uuid' => $matchedDia?->plano_pagamento_uuid,
                        'plano_pagamento_nome' => $matchedDia?->planoPagamento?->nome,
                    ],
                    'pode_faturar' => $this->summarizePreviewFaturas($previews),
                    'faturado' => $this->summarizePersistedFaturas($faturasPersistidas),
                ];
            })
            ->values()
            ->all();

        $totalPreviews = collect($contextos)->sum('pode_faturar.faturas_count');
        $totalPersistidas = collect($contextos)->sum('faturado.faturas_count');
        $totalItensElegiveis = collect($contextos)->sum('pode_faturar.itens_count');
        $totalItensFaturados = collect($contextos)->sum('faturado.itens_count');

        return [
            'data_referencia' => $dataReferencia->toDateString(),
            'resumo' => [
                'parametros_considerados' => $simulacao['resumo']['parametros_considerados'] ?? $parametros->count(),
                'parametros_agendados' => $simulacao['resumo']['parametros_agendados'] ?? 0,
                'parametros_com_erro' => $simulacao['resumo']['parametros_com_erro'] ?? 0,
                'contextos' => count($contextos),
                'faturas_elegiveis' => $totalPreviews,
                'faturas_faturadas' => $totalPersistidas,
                'itens_elegiveis' => $totalItensElegiveis,
                'itens_faturados' => $totalItensFaturados,
            ],
            'contextos' => $contextos,
            'erros' => $simulacao['erros'] ?? [],
        ];
    }

    private function summarizePreviewFaturas(Collection $previews): array
    {
        return [
            'faturas_count' => $previews->count(),
            'itens_count' => (int) $previews->sum('itens_count'),
            'valor_bruto_total' => $this->formatDecimal($previews->sum(fn (array $fatura) => (float) ($fatura['valor_bruto'] ?? 0))),
            'valor_taxa_total' => $this->formatDecimal($previews->sum(fn (array $fatura) => (float) ($fatura['valor_taxa'] ?? 0))),
            'valor_final_total' => $this->formatDecimal($previews->sum(fn (array $fatura) => (float) ($fatura['valor_final'] ?? 0))),
            'faturas' => $previews->all(),
        ];
    }

    private function summarizePersistedFaturas(Collection $faturas): array
    {
        return [
            'faturas_count' => $faturas->count(),
            'itens_count' => (int) $faturas->sum(fn ($fatura) => $fatura->itens->count()),
            'valor_bruto_total' => $this->formatDecimal($faturas->sum(fn ($fatura) => (float) $fatura->valor_bruto)),
            'valor_taxa_total' => $this->formatDecimal($faturas->sum(fn ($fatura) => (float) $fatura->valor_taxa)),
            'valor_final_total' => $this->formatDecimal($faturas->sum(fn ($fatura) => (float) $fatura->valor_final)),
            'faturas' => $faturas
                ->map(fn ($fatura) => $this->formatFatura($fatura, true))
                ->values()
                ->all(),
        ];
    }

    private function resolveMatchedBillingDay(?TipoFaturamento $tipoFaturamento, Carbon $dataReferencia): ?TipoFaturamentoDia
    {
        if ($tipoFaturamento === null) {
            return null;
        }

        $weekday = $dataReferencia->dayOfWeekIso;

        return $tipoFaturamento->dias
            ->sortBy('dias')
            ->first(function (TipoFaturamentoDia $dia) use ($weekday) {
                return $dia->execucaoDias->contains(fn ($execucaoDia) => (int) $execucaoDia->dias === $weekday);
            });
    }
}
