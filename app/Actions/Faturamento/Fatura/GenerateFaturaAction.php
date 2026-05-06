<?php

namespace App\Actions\Faturamento\Fatura;

use App\Actions\Faturamento\Fatura\Concerns\FormatsFatura;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamento;
use App\Models\Comercial\TabelaDeApoio\TipoFaturamentoDia;
use App\Models\Faturamento\ParametroFatura;
use App\Repositories\Faturamento\FaturaItemRepository;
use App\Repositories\Faturamento\FaturaRepository;
use App\Repositories\Faturamento\LancamentoItemRepository;
use App\Repositories\Faturamento\OperacaoRepository;
use App\Repositories\Faturamento\ParametroFaturaRepository;
use App\Services\Faturamento\ParametroFaturaFinanceiroValidator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Throwable;

class GenerateFaturaAction
{
    use FormatsFatura;

    public function __construct(
        private readonly ParametroFaturaRepository $parametroFaturaRepository,
        private readonly LancamentoItemRepository $lancamentoItemRepository,
        private readonly OperacaoRepository $operacaoRepository,
        private readonly FaturaRepository $faturaRepository,
        private readonly FaturaItemRepository $faturaItemRepository,
        private readonly IntegrateFinanceiroFaturaAction $integrateFinanceiroFaturaAction,
        private readonly ParametroFaturaFinanceiroValidator $parametroFaturaFinanceiroValidator,
    ) {
    }

    public function execute(array $payload = []): array
    {
        $dataReferencia = Carbon::parse($payload['data_referencia'] ?? now()->toDateString())->startOfDay();
        $simular = (bool) ($payload['simular'] ?? false);
        $parametros = $this->parametroFaturaRepository->listActiveForGeneration($payload);

        $result = [
            'data_referencia' => $dataReferencia->toDateString(),
            'simular' => $simular,
            'resumo' => [
                'parametros_considerados' => $parametros->count(),
                'parametros_agendados' => 0,
                'parametros_com_erro' => 0,
                'faturas_geradas' => 0,
                'itens_gerados' => 0,
                'valor_bruto_total' => '0.00',
                'valor_taxa_total' => '0.00',
                'valor_final_total' => '0.00',
            ],
            'faturas' => [],
            'erros' => [],
        ];

        $duplicateKeys = $parametros
            ->groupBy(fn (ParametroFatura $parametro) => $parametro->pessoa_uuid.'|'.$parametro->produto_servicos_uuid)
            ->filter(fn (Collection $group) => $group->count() > 1)
            ->keys()
            ->all();

        foreach ($parametros as $parametro) {
            $contextKey = $parametro->pessoa_uuid.'|'.$parametro->produto_servicos_uuid;

            if (in_array($contextKey, $duplicateKeys, true)) {
                $result['resumo']['parametros_com_erro']++;
                $result['erros'][] = [
                    'parametro_fatura_uuid' => $parametro->uuid,
                    'pessoa_uuid' => $parametro->pessoa_uuid,
                    'produto_servicos_uuid' => $parametro->produto_servicos_uuid,
                    'erro' => 'Existe mais de um parametro ativo para a mesma combinacao de pessoa e produto.',
                ];

                continue;
            }

  
            if (!$this->tipoFaturamentoHasPlanoConfiguradoEmTodosOsDias($parametro->tipoFaturamento)) {
                $result['resumo']['parametros_com_erro']++;
                $result['erros'][] = [
                    'parametro_fatura_uuid' => $parametro->uuid,
                    'pessoa_uuid' => $parametro->pessoa_uuid,
                    'produto_servicos_uuid' => $parametro->produto_servicos_uuid,
                    'erro' => 'Tipo de faturamento sem plano de pagamento configurado em todos os dias.',
                ];

                continue;
            }

            $matchedDia = $this->resolveMatchedBillingDay($parametro->tipoFaturamento, $dataReferencia);
            if ($matchedDia === null) {
                if ($parametro->tipoFaturamento?->dias?->isEmpty() ?? true) {
                    $result['resumo']['parametros_com_erro']++;
                    $result['erros'][] = [
                        'parametro_fatura_uuid' => $parametro->uuid,
                        'pessoa_uuid' => $parametro->pessoa_uuid,
                        'produto_servicos_uuid' => $parametro->produto_servicos_uuid,
                        'erro' => 'Tipo de faturamento sem agenda valida.',
                    ];
                }

                continue;
            }

            $tipoDocumentoUuids = $parametro->tipoFaturamento->origemDocumentos
                ->pluck('tipo_documento_uuid')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($tipoDocumentoUuids === []) {
                $result['resumo']['parametros_com_erro']++;
                $result['erros'][] = [
                    'parametro_fatura_uuid' => $parametro->uuid,
                    'pessoa_uuid' => $parametro->pessoa_uuid,
                    'produto_servicos_uuid' => $parametro->produto_servicos_uuid,
                    'erro' => 'Tipo de faturamento sem origem documental valida.',
                ];

                continue;
            }

            $result['resumo']['parametros_agendados']++;

            $regras = $this->resolveRulesByParametro($parametro);

            foreach ($regras as $rule) {
                try {
                    $preview = $this->buildPreview($parametro, $matchedDia, $dataReferencia, $tipoDocumentoUuids, $rule);

                    if ($preview === null) {
                        continue;
                    }

                    if ($simular) {
                        $publicPreview = $this->makePublicPreview($preview);
                        $result['faturas'][] = $publicPreview;
                        $result['resumo']['itens_gerados'] += $publicPreview['itens_count'];
                        $result['resumo']['valor_bruto_total'] = $this->sumMoney($result['resumo']['valor_bruto_total'], $publicPreview['valor_bruto']);
                        $result['resumo']['valor_taxa_total'] = $this->sumMoney($result['resumo']['valor_taxa_total'], $publicPreview['valor_taxa']);
                        $result['resumo']['valor_final_total'] = $this->sumMoney($result['resumo']['valor_final_total'], $publicPreview['valor_final']);
                        $result['resumo']['faturas_geradas']++;

                        continue;
                    }

                    $persisted = DB::transaction(function () use ($preview, $rule) {
                        $fatura = $this->faturaRepository->create($preview['attributes']);
                        $this->faturaItemRepository->insertMany($preview['items']);
                        $fatura = $this->faturaRepository->findByUuidOrFail($fatura->uuid, [
                            'parametroFatura',
                            'pessoa.pessoaEmpresa',
                            'planoPagamento',
                        ]);
                        $this->integrateFinanceiroFaturaAction->execute($fatura);

                        if ($rule['tipo'] === 'LANCAMENTO') {
                            $this->lancamentoItemRepository->markAsFaturado($preview['source_uuids'], $fatura->uuid);
                        } else {
                            $this->operacaoRepository->markAsFaturado($preview['source_uuids'], $fatura->uuid);
                        }

                        return $this->faturaRepository->findByUuidOrFail($fatura->uuid, [
                            'pessoa.juridica',
                            'produtoServico',
                            'planoPagamento',
                            'tipoFaturamento',
                            'itens.lancamento',
                            'itens.tipoDocumento',
                        ]);
                    });

                    $formatted = $this->formatFatura($persisted, true);
                    $result['faturas'][] = $formatted;
                    $result['resumo']['itens_gerados'] += $preview['itens_count'];
                    $result['resumo']['valor_bruto_total'] = $this->sumMoney($result['resumo']['valor_bruto_total'], $preview['valor_bruto']);
                    $result['resumo']['valor_taxa_total'] = $this->sumMoney($result['resumo']['valor_taxa_total'], $preview['valor_taxa']);
                    $result['resumo']['valor_final_total'] = $this->sumMoney($result['resumo']['valor_final_total'], $preview['valor_final']);
                    $result['resumo']['faturas_geradas']++;
                } catch (Throwable $exception) {
                    $result['resumo']['parametros_com_erro']++;
                    $result['erros'][] = [
                        'parametro_fatura_uuid' => $parametro->uuid,
                        'pessoa_uuid' => $parametro->pessoa_uuid,
                        'produto_servicos_uuid' => $parametro->produto_servicos_uuid,
                        'tipo' => $rule['tipo'],
                        'erro' => $this->resolvePublicErrorMessage($exception, $rule['tipo']),
                    ];
                }
            }
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $tipoDocumentoUuids
     * @param  array{tipo: string, regra_origem: string}  $rule
     * @return array<string, mixed>|null
     */
    private function buildPreview(
        ParametroFatura $parametro,
        TipoFaturamentoDia $matchedDia,
        Carbon $dataReferencia,
        array $tipoDocumentoUuids,
        array $rule
    ): ?array {
        if (empty($matchedDia->plano_pagamento_uuid)) {
            throw new \RuntimeException(
                'Tipo de faturamento sem plano de pagamento configurado para o dia de faturamento.'
            );
        }

        $context = [
            'pessoa_uuid' => $parametro->pessoa_uuid,
            'produto_servicos_uuid' => $parametro->produto_servicos_uuid,
            'data_referencia' => $dataReferencia->toDateString(),
            'tipo_documento_uuids' => $tipoDocumentoUuids,
            'regra_origem' => $rule['regra_origem'],
        ];

        $sources = $rule['tipo'] === 'LANCAMENTO'
            ? $this->lancamentoItemRepository->listEligibleForFatura($context)
            : $this->operacaoRepository->listEligibleForFatura($context);

        if ($sources->isEmpty()) {
            return null;
        }

        $valorBruto = 0.0;
        $valorTaxa = 0.0;
        $valorFinal = 0.0;
        $items = [];
        $publicItems = [];
        $sourceUuids = [];
        $periodoInicio = null;
        $periodoFim = null;
        $headerTaxRates = [];

        foreach ($sources as $source) {
            $isLancamentoRule = $rule['tipo'] === 'LANCAMENTO';
            $fatoGeradorTipo = $isLancamentoRule ? 'LANCAMENTO_ITEM' : 'OPERACAO';
            $lancamentoItemUuid = $isLancamentoRule ? ($source->lancamento_item_uuid ?? null) : null;
            $operacaoUuid = $isLancamentoRule ? null : ($source->operacao_uuid ?? null);
            $valorOrigem = (float) $source->valor_origem;
            $taxaSnapshot = (float) $parametro->taxa;
            $valorTaxaItem = round($valorOrigem * ($taxaSnapshot / 100), 2);

            if (! $isLancamentoRule && $source->taxa_percentual_snapshot !== null) {
                $taxaSnapshot = (float) $source->taxa_percentual_snapshot;
                $valorTaxaItem = round((float) ($source->valor_taxa_snapshot ?? 0), 2);
            }

            $valorTotalItem = round($valorOrigem + $valorTaxaItem, 2);
            $dataOrigem = Carbon::parse($source->data_origem)->toDateString();

            $periodoInicio = $periodoInicio === null || $dataOrigem < $periodoInicio ? $dataOrigem : $periodoInicio;
            $periodoFim = $periodoFim === null || $dataOrigem > $periodoFim ? $dataOrigem : $periodoFim;

            $items[] = [
                'uuid' => null,
                'fatura_uuid' => null,
                'fato_gerador_tipo' => $fatoGeradorTipo,
                'lancamento_uuid' => $source->lancamento_uuid,
                'lancamento_item_uuid' => $lancamentoItemUuid,
                'operacao_uuid' => $operacaoUuid,
                'tipo_documento_uuid' => $source->tipo_documento_uuid,
                'data_origem' => $dataOrigem,
                'valor_origem' => $valorOrigem,
                'valor_taxa' => $valorTaxaItem,
                'valor_total' => $valorTotalItem,
                'metadata' => json_encode([
                    'regra_origem' => $rule['regra_origem'],
                    'tipo_faturamento_uuid' => $parametro->tipo_faturamento_uuid,
                    'origem_taxa' => ! $isLancamentoRule && $source->taxa_percentual_snapshot !== null ? 'operacao' : 'parametro_fatura',
                    'taxa_percentual_snapshot' => $taxaSnapshot,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $publicItems[] = [
                'fato_gerador_tipo' => $fatoGeradorTipo,
                'lancamento_uuid' => $source->lancamento_uuid,
                'lancamento_item_uuid' => $lancamentoItemUuid,
                'operacao_uuid' => $operacaoUuid,
                'tipo_documento_uuid' => $source->tipo_documento_uuid,
                'tipo_documento_nome' => $source->tipo_documento_nome ?? null,
                'numero_documento' => $source->numero_documento ?? null,
                'data_origem' => $dataOrigem,
                'valor_origem' => $valorOrigem,
                'valor_taxa' => $valorTaxaItem,
                'valor_total' => $valorTotalItem,
                'metadata' => [
                    'regra_origem' => $rule['regra_origem'],
                    'tipo_faturamento_uuid' => $parametro->tipo_faturamento_uuid,
                    'origem_taxa' => ! $isLancamentoRule && $source->taxa_percentual_snapshot !== null ? 'operacao' : 'parametro_fatura',
                    'taxa_percentual_snapshot' => $taxaSnapshot,
                ],
            ];

            $sourceUuids[] = $rule['tipo'] === 'LANCAMENTO'
                ? $source->lancamento_item_uuid
                : $source->operacao_uuid;

            $valorBruto += $valorOrigem;
            $valorTaxa += $valorTaxaItem;
            $valorFinal += $valorTotalItem;
            $headerTaxRates[] = round($taxaSnapshot, 2);
        }

        $headerTaxaSnapshot = $this->resolveHeaderTaxaSnapshot(
            fallbackTaxa: (float) $parametro->taxa,
            valorBruto: $valorBruto,
            valorTaxa: $valorTaxa,
            taxRates: $headerTaxRates,
        );

        $faturaUuid = (string) Str::uuid();

        $items = array_map(function (array $item) use ($faturaUuid): array {
            $item['uuid'] = (string) Str::uuid();
            $item['fatura_uuid'] = $faturaUuid;

            return $item;
        }, $items);

        $publicItems = array_map(function (array $item, array $publicItem): array {
            return [
                'uuid' => $item['uuid'],
                'fato_gerador_tipo' => $publicItem['fato_gerador_tipo'],
                'lancamento_uuid' => $publicItem['lancamento_uuid'],
                'lancamento_item_uuid' => $publicItem['lancamento_item_uuid'],
                'operacao_uuid' => $publicItem['operacao_uuid'],
                'tipo_documento_uuid' => $publicItem['tipo_documento_uuid'],
                'tipo_documento_nome' => $publicItem['tipo_documento_nome'],
                'numero_documento' => $publicItem['numero_documento'],
                'data_origem' => $publicItem['data_origem'],
                'valor_origem' => $this->formatDecimal($publicItem['valor_origem']),
                'valor_taxa' => $this->formatDecimal($publicItem['valor_taxa']),
                'valor_total' => $this->formatDecimal($publicItem['valor_total']),
                'metadata' => $publicItem['metadata'],
            ];
        }, $items, $publicItems);

        $attributes = [
            'uuid' => $faturaUuid,
            'pessoa_uuid' => $parametro->pessoa_uuid,
            'produto_servicos_uuid' => $parametro->produto_servicos_uuid,
            'parametro_fatura_uuid' => $parametro->uuid,
            'plano_pagamento_uuid' => $matchedDia->plano_pagamento_uuid,
            'tipo_faturamento_uuid' => $parametro->tipo_faturamento_uuid,
            'data' => $dataReferencia->toDateString(),
            'regra_origem' => $rule['regra_origem'],
            'tipo' => $rule['tipo'],
            'status' => 'ABERTA',
            'periodo_inicio' => $periodoInicio,
            'periodo_fim' => $periodoFim,
            'data_vencimento' => null,
            'taxa_snapshot' => $headerTaxaSnapshot,
            'valor_bruto' => round($valorBruto, 2),
            'valor_taxa' => round($valorTaxa, 2),
            'valor_final' => round($valorFinal, 2),
            'envio_valor' => round($valorFinal, 2),
            'financeiro_integrado' => false,
            'financeiro_fatura_uuid' => null,
        ];

        return [
            'uuid' => $faturaUuid,
            'serial' => null,
            'pessoa_uuid' => $parametro->pessoa_uuid,
            'pessoa_nome' => $this->resolvePessoaNome($parametro->pessoa),
            'produto_servicos_uuid' => $parametro->produto_servicos_uuid,
            'produto_servicos_nome' => $parametro->produtoServico?->nome,
            'parametro_fatura_uuid' => $parametro->uuid,
            'plano_pagamento_uuid' => $matchedDia->plano_pagamento_uuid,
            'plano_pagamento_nome' => $matchedDia->planoPagamento?->nome,
            'tipo_faturamento_uuid' => $parametro->tipo_faturamento_uuid,
            'tipo_faturamento_nome' => $parametro->tipoFaturamento?->nome,
            'data' => $dataReferencia->toDateString(),
            'regra_origem' => $rule['regra_origem'],
            'tipo' => $rule['tipo'],
            'status' => 'ABERTA',
            'periodo_inicio' => $periodoInicio,
            'periodo_fim' => $periodoFim,
            'taxa_snapshot' => $this->formatDecimal($headerTaxaSnapshot),
            'valor_bruto' => $this->formatDecimal($valorBruto),
            'valor_taxa' => $this->formatDecimal($valorTaxa),
            'valor_final' => $this->formatDecimal($valorFinal),
            'envio_valor' => $this->formatDecimal($valorFinal),
            'itens_count' => count($items),
            'itens' => $publicItems,
            'attributes' => $attributes,
            'items' => $items,
            'source_uuids' => $sourceUuids,
        ];
    }

    /**
     * @param  array<string, mixed>  $preview
     * @return array<string, mixed>
     */
    private function makePublicPreview(array $preview): array
    {
        unset($preview['attributes'], $preview['items'], $preview['source_uuids']);

        return $preview;
    }

    /**
     * @param  array<int, float>  $taxRates
     */
    private function resolveHeaderTaxaSnapshot(
        float $fallbackTaxa,
        float $valorBruto,
        float $valorTaxa,
        array $taxRates,
    ): float {
        if ($taxRates === []) {
            return round($fallbackTaxa, 2);
        }

        $normalizedRates = array_values(array_unique(array_map(
            fn (float $taxRate) => number_format($taxRate, 2, '.', ''),
            $taxRates
        )));

        if (count($normalizedRates) === 1) {
            return round((float) $normalizedRates[0], 2);
        }

        if ($valorBruto <= 0) {
            return round($fallbackTaxa, 2);
        }

        return round(($valorTaxa / $valorBruto) * 100, 2);
    }

    /**
     * @return array<int, array{tipo: string, regra_origem: string}>
     */
    private function resolveRulesByParametro(ParametroFatura $parametro): array
    {
        $hasEmissao = $parametro->tipoFaturamento->origemDocumentos
            ->contains(fn ($item) => $item->nome_origem === 'EMISSAO');

        return [
            [
                'tipo' => 'LANCAMENTO',
                'regra_origem' => $hasEmissao ? 'EMISSAO' : 'CONSUMO',
            ],
            [
                'tipo' => 'CONSUMO',
                'regra_origem' => 'CONSUMO',
            ],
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

    private function tipoFaturamentoHasPlanoConfiguradoEmTodosOsDias(?TipoFaturamento $tipoFaturamento): bool
    {
        return $tipoFaturamento !== null
            && $tipoFaturamento->dias->isNotEmpty()
            && $tipoFaturamento->dias->every(
                static fn (TipoFaturamentoDia $dia) => !empty($dia->plano_pagamento_uuid)
            );
    }

    private function sumMoney(string $current, string $addition): string
    {
        return number_format((float) $current + (float) $addition, 2, '.', '');
    }

    private function resolvePublicErrorMessage(Throwable $exception, string $tipo): string
    {
        if ($exception instanceof QueryException) {
            if (($exception->errorInfo[0] ?? null) === '23505') {
                return $tipo === 'CONSUMO'
                    ? 'Ja existem itens de faturamento vinculados para uma ou mais operacoes selecionadas.'
                    : 'Ja existem itens de faturamento vinculados para um ou mais lancamentos selecionados.';
            }

            return 'Erro ao persistir faturamento.';
        }

        return $exception->getMessage();
    }
}
