<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoBaixaFinanceiroFaturaService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class StoreEstornoAdiantamentoAction
{
    public function __construct(
        private readonly FinanceiroFaturaRepository $repository,
        private readonly ContabilizacaoBaixaFinanceiroFaturaService $contabilizacaoBaixaService,
    )
    {
    }

    public function execute(array $data): array
    {
        $faturaBaixa = $this->repository->findByUuidOrFail((string) $data['financeiro_fatura_baixa_uuid']);
        $faturaFilha = $this->repository->findFaturaFilhaPorOrigem($faturaBaixa)
            ?? $this->repository->findFaturaRemanescenteParcial($faturaBaixa);

        if ($faturaFilha !== null) {
            throw new DomainException(sprintf(
                'A fatura pai %s possui fatura remanescente %s. Exclua a fatura filha antes de estornar a fatura pai.',
                $faturaBaixa->serial,
                $faturaFilha->serial
            ));
        }

        $consumosLiquidos = $this->repository->getConsumosLiquidosPorFaturaBaixa((string) $faturaBaixa->uuid);
        $valorBaixaAtual = round((float) ($faturaBaixa->valor_baixa ?? 0), 2);
        $valorAjustadoFatura = $this->resolveValorAjustadoFatura($faturaBaixa);

        if ($consumosLiquidos->isEmpty()) {
            return $this->estornarBaixaDireta(
                $faturaBaixa,
                $this->resolveDescricao($data, (string) $faturaBaixa->uuid, false)
            );
        }

        $descricao = $this->resolveDescricao($data, (string) $faturaBaixa->uuid, true);

        $totalEstornado = round((float) $consumosLiquidos->sum('consumo_liquido'), 2);
        $valorBaixaAtualizado = round(max(0, $valorBaixaAtual - $totalEstornado), 2);
        $statusAtualizado = $valorBaixaAtualizado >= $valorAjustadoFatura
            ? FaturaStatus::PAGA
            : FaturaStatus::ABERTA;
        $dataBaixaAtualizada = $statusAtualizado === FaturaStatus::PAGA
            ? ($faturaBaixa->data_baixa?->toDateString() ?? now()->toDateString())
            : null;

        $movimentacoes = DB::transaction(function () use (
            $consumosLiquidos,
            $faturaBaixa,
            $descricao,
            $statusAtualizado,
            $dataBaixaAtualizada,
            $valorBaixaAtualizado
        ) {
            $created = new Collection();

            foreach ($consumosLiquidos as $consumo) {
                $adiantamentoUuid = (string) $consumo->financeiro_fatura_uuid;
                $valorEstorno = round((float) ($consumo->consumo_liquido ?? 0), 2);

                if ($adiantamentoUuid === '' || $valorEstorno <= 0) {
                    throw new DomainException('Consumo inválido encontrado para estorno.');
                }

                $adiantamento = $this->repository->findByUuidOrFail($adiantamentoUuid);

                if (!(bool) $adiantamento->adiantamento) {
                    throw new DomainException("A fatura {$adiantamento->uuid} não é um adiantamento válido para estorno.");
                }

                $created->push($this->repository->createMovimentacaoAdiantamento([
                    'financeiro_fatura_uuid' => $adiantamento->uuid,
                    'financeiro_fatura_baixa_uuid' => $faturaBaixa->uuid,
                    'valor' => -$valorEstorno,
                    'descricao' => $descricao,
                ]));
            }

            if ($created->isEmpty()) {
                throw new DomainException('Não foi possível gerar movimentações de estorno para a fatura informada.');
            }

            $this->repository->update($faturaBaixa, [
                'status' => $statusAtualizado,
                'data_baixa' => $dataBaixaAtualizada,
                'valor_baixa' => $valorBaixaAtualizado > 0 ? $valorBaixaAtualizado : null,
            ]);

            return $created;
        });

        $consumoLiquidoRestante = round((float) $this->repository
            ->getConsumosLiquidosPorFaturaBaixa((string) $faturaBaixa->uuid)
            ->sum('consumo_liquido'), 2);

        return [
            'data' => [
                'tipo_estorno' => 'consumo_adiantamento',
                'financeiro_fatura_baixa_uuid' => (string) $faturaBaixa->uuid,
                'descricao' => $descricao,
                'total_estornado' => $totalEstornado,
                'consumo_liquido_restante' => $consumoLiquidoRestante,
                'fatura_baixa_status' => $statusAtualizado->value,
                'fatura_baixa_valor_baixa' => $valorBaixaAtualizado > 0 ? $valorBaixaAtualizado : null,
                'fatura_baixa_data_baixa' => $dataBaixaAtualizada,
                'movimentacoes' => $movimentacoes->map(function ($movimentacao) {
                    return [
                        'movimentacao_uuid' => $movimentacao->uuid,
                        'financeiro_fatura_uuid' => $movimentacao->financeiro_fatura_uuid,
                        'financeiro_fatura_baixa_uuid' => $movimentacao->financeiro_fatura_baixa_uuid,
                        'valor_estornado' => abs((float) $movimentacao->valor),
                        'created_at' => $movimentacao->created_at,
                    ];
                })->values()->all(),
            ],
        ];
    }

    private function estornarBaixaDireta(
        FinanceiroFatura $faturaBaixa,
        string $descricao
    ): array
    {
        $possuiBaixa = $faturaBaixa->status === FaturaStatus::PAGA
            || $faturaBaixa->data_baixa !== null
            || round((float) ($faturaBaixa->valor_baixa ?? 0), 2) > 0;

        if (!$possuiBaixa) {
            throw new DomainException('A fatura informada não possui baixa para estorno.');
        }

        $valorBaixaAtual = round((float) ($faturaBaixa->valor_baixa ?? 0), 2);

        DB::transaction(function () use ($faturaBaixa) {
            if ($this->shouldContabilizarEstornoBaixaDireta($faturaBaixa)) {
                $this->contabilizacaoBaixaService->estornarBaixaDireta(
                    $faturaBaixa,
                    round((float) ($faturaBaixa->valor_baixa ?? 0), 2)
                );
            }

            $this->repository->update($faturaBaixa, [
                'status' => FaturaStatus::ABERTA,
                'data_baixa' => null,
                'valor_baixa' => null,
                'juros' => null,
                'multa' => null,
                'desconto' => null,
            ]);
        });

        return [
            'data' => [
                'tipo_estorno' => 'baixa_direta',
                'financeiro_fatura_baixa_uuid' => (string) $faturaBaixa->uuid,
                'descricao' => $descricao,
                'total_estornado' => $valorBaixaAtual,
                'consumo_liquido_restante' => 0.0,
                'fatura_baixa_status' => FaturaStatus::ABERTA->value,
                'fatura_baixa_valor_baixa' => null,
                'fatura_baixa_data_baixa' => null,
                'movimentacoes' => [],
            ],
        ];
    }

    private function resolveDescricao(array $data, string $faturaBaixaUuid, bool $comAdiantamento): string
    {
        if (isset($data['descricao']) && trim((string) $data['descricao']) !== '') {
            return trim((string) $data['descricao']);
        }

        if ($comAdiantamento) {
            return sprintf(
                'Estorno integral de consumo de adiantamentos da fatura de baixa %s',
                $faturaBaixaUuid
            );
        }

        return sprintf(
            'Estorno integral da baixa da fatura %s sem consumo de adiantamento',
            $faturaBaixaUuid
        );
    }

    private function resolveValorAjustadoFatura(FinanceiroFatura $fatura): float
    {
        return round(
            (float) ($fatura->valor ?? 0)
            + (float) ($fatura->juros ?? 0)
            + (float) ($fatura->multa ?? 0)
            - (float) ($fatura->desconto ?? 0),
            2
        );
    }

    private function shouldContabilizarEstornoBaixaDireta(FinanceiroFatura $fatura): bool
    {
        $valorBaixa = round((float) ($fatura->valor_baixa ?? 0), 2);

        if ($valorBaixa <= 0) {
            return false;
        }

        return round((float) ($fatura->juros ?? 0), 2) === 0.0
            && round((float) ($fatura->multa ?? 0), 2) === 0.0
            && round((float) ($fatura->desconto ?? 0), 2) === 0.0;
    }
}
