<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoBaixaFinanceiroFaturaService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BaixaFinanceiroFaturaAction
{
    public function __construct(
        private readonly FinanceiroFaturaRepository $repository,
        private readonly ContabilizacaoBaixaFinanceiroFaturaService $contabilizacaoBaixaService,
    )
    {
    }

    public function execute(
        string $uuid,
        float $valorPago,
        ?string $dataBaixa = null,
        ?float $juros = null,
        ?float $multa = null,
        ?float $desconto = null,
        array $adiantamentos = [],
        ?string $contaFluxoUuid = null,
        bool $atualizarContaFluxo = false
    ): array
    {
        $fatura = $this->repository->findByUuidOrFail($uuid);
        $dataBaixaValue = $this->resolveDataBaixa($dataBaixa);
        $valoresBaixa = $this->normalizeValoresBaixa($juros, $multa, $desconto);

        if ($fatura->status === FaturaStatus::PAGA) {
            throw new DomainException('Fatura já está paga.');
        }

        $valorOriginal = round((float) ($fatura->valor ?? 0), 2);
        $valorPago = round($valorPago, 2);
        $valorAjustado = $this->resolveValorAjustado(
            $valorOriginal,
            $valoresBaixa['juros'],
            $valoresBaixa['multa'],
            $valoresBaixa['desconto']
        );

        if ($valorOriginal <= 0) {
            throw new DomainException('Fatura sem valor não pode receber baixa.');
        }

        if ($valorPago < 0) {
            throw new DomainException('Valor pago complementar não pode ser negativo.');
        }

        if ($valorAjustado <= 0) {
            throw new DomainException('Valor ajustado da baixa precisa ser maior que zero.');
        }

        $consumosAdiantamento = $this->resolveConsumosAdiantamento($fatura, $adiantamentos);
        $totalConsumidoAdiantamento = round(array_reduce(
            $consumosAdiantamento,
            static fn (float $carry, array $item) => $carry + $item['valor'],
            0.0
        ), 2);
        $valorPagoEfetivo = round($valorPago + $totalConsumidoAdiantamento, 2);

        if ($valorPagoEfetivo <= 0) {
            throw new DomainException('Informe valor complementar ou consumo de adiantamento para realizar a baixa.');
        }

        return DB::transaction(function () use (
            $fatura,
            $valorPagoEfetivo,
            $valorAjustado,
            $dataBaixaValue,
            $valoresBaixa,
            $consumosAdiantamento,
            $contaFluxoUuid,
            $atualizarContaFluxo
        ) {
            if ($valorPagoEfetivo >= $valorAjustado) {
                $payloadAtualizacao = [
                    'status' => FaturaStatus::PAGA,
                    'data_baixa' => $dataBaixaValue,
                    'valor_baixa' => $valorAjustado,
                    'juros' => $valoresBaixa['juros'],
                    'multa' => $valoresBaixa['multa'],
                    'desconto' => $valoresBaixa['desconto'],
                ];

                if ($atualizarContaFluxo && $contaFluxoUuid !== null) {
                    $payloadAtualizacao['conta_fluxo_uuid'] = $contaFluxoUuid;
                }

                $quitada = $this->repository->update($fatura, $payloadAtualizacao);
                $this->contabilizarBaixaDiretaSeElegivel(
                    $quitada,
                    $valorAjustado,
                    $dataBaixaValue,
                    $consumosAdiantamento,
                    $valoresBaixa
                );

                $this->registrarMovimentacoesAdiantamento($quitada, $consumosAdiantamento);

                return [
                    'tipo_baixa' => 'completa',
                    'fatura' => $quitada->fresh(),
                ];
            }

            $valorRestante = round($valorAjustado - $valorPagoEfetivo, 2);

            if ($valorRestante <= 0) {
                $payloadAtualizacao = [
                    'status' => FaturaStatus::PAGA,
                    'data_baixa' => $dataBaixaValue,
                    'valor_baixa' => $valorAjustado,
                    'juros' => $valoresBaixa['juros'],
                    'multa' => $valoresBaixa['multa'],
                    'desconto' => $valoresBaixa['desconto'],
                ];

                if ($atualizarContaFluxo && $contaFluxoUuid !== null) {
                    $payloadAtualizacao['conta_fluxo_uuid'] = $contaFluxoUuid;
                }

                $quitada = $this->repository->update($fatura, $payloadAtualizacao);
                $this->contabilizarBaixaDiretaSeElegivel(
                    $quitada,
                    $valorAjustado,
                    $dataBaixaValue,
                    $consumosAdiantamento,
                    $valoresBaixa
                );

                $this->registrarMovimentacoesAdiantamento($quitada, $consumosAdiantamento);

                return [
                    'tipo_baixa' => 'completa',
                    'fatura' => $quitada->fresh(),
                ];
            }

            $payloadAtualizacao = [
                'status' => FaturaStatus::PAGA,
                'data_baixa' => $dataBaixaValue,
                'valor_baixa' => $valorPagoEfetivo,
                'juros' => $valoresBaixa['juros'],
                'multa' => $valoresBaixa['multa'],
                'desconto' => $valoresBaixa['desconto'],
            ];

            if ($atualizarContaFluxo && $contaFluxoUuid !== null) {
                $payloadAtualizacao['conta_fluxo_uuid'] = $contaFluxoUuid;
            }

            $quitada = $this->repository->update($fatura, $payloadAtualizacao);
            $this->contabilizarBaixaDiretaSeElegivel(
                $quitada,
                $valorPagoEfetivo,
                $dataBaixaValue,
                $consumosAdiantamento,
                $valoresBaixa
            );

            $novaFatura = $this->repository->create($this->replicatePayload($quitada, $valorRestante));
            $this->registrarMovimentacoesAdiantamento($quitada, $consumosAdiantamento);

            return [
                'tipo_baixa' => 'parcial',
                'fatura' => $quitada->fresh(),
                'nova_fatura' => $novaFatura->fresh(),
            ];
        });
    }

    private function replicatePayload(FinanceiroFatura $fatura, float $novoValor): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'empresa_uuid' => $fatura->empresa_uuid,
            'uuid_pessoa' => $fatura->uuid_pessoa,
            'pessoa_uuid' => $fatura->pessoa_uuid,
            'historico_uuid' => $fatura->historico_uuid,
            'categoria_financeira_uuid' => $fatura->categoria_financeira_uuid,
            'centro_custo_uuid' => $fatura->centro_custo_uuid,
            'conta_fluxo_uuid' => $fatura->conta_fluxo_uuid,
            'status_fatura_personalizado_uuid' => $fatura->status_fatura_personalizado_uuid,
            'tipo' => $fatura->tipo,
            'documento' => $fatura->documento,
            'serie' => $fatura->serie,
            'emissao' => $fatura->emissao,
            'lancamento' => $fatura->lancamento,
            'vencimento' => $fatura->vencimento,
            'data_baixa' => null,
            'valor_baixa' => null,
            'juros' => null,
            'multa' => null,
            'desconto' => null,
            'numero_parcela' => $fatura->numero_parcela,
            'total_parcelas' => $fatura->total_parcelas,
            'valor' => $novoValor,
            'observacao' => $this->resolveObservacaoFaturaRemanescente($fatura),
            'status' => FaturaStatus::ABERTA,
            'adiantamento' => $fatura->adiantamento,
            'parcelamento_serial' => $fatura->parcelamento_serial,
        ];
    }

    private function resolveObservacaoFaturaRemanescente(FinanceiroFatura $fatura): string
    {
        $marcador = $this->resolveMarcadorRemanescente($fatura);
        $observacaoOriginal = trim((string) ($fatura->observacao ?? ''));

        if ($observacaoOriginal === '') {
            return $marcador;
        }

        if (str_contains($observacaoOriginal, $marcador)) {
            return $observacaoOriginal;
        }

        return $observacaoOriginal . PHP_EOL . $marcador;
    }

    private function resolveMarcadorRemanescente(FinanceiroFatura $fatura): string
    {
        $origemUuid = (string) $fatura->uuid;
        $origemSerial = $fatura->serial !== null ? (int) $fatura->serial : null;

        if ($origemSerial === null) {
            return sprintf('[REMANESCENTE_BAIXA_ORIGEM:%s]', $origemUuid);
        }

        return sprintf(
            '[REMANESCENTE_BAIXA_ORIGEM:%s][REMANESCENTE_BAIXA_ORIGEM_SERIAL:%d]',
            $origemUuid,
            $origemSerial
        );
    }

    private function resolveDataBaixa(?string $dataBaixa): string
    {
        if ($dataBaixa === null || $dataBaixa === '') {
            return now()->toDateString();
        }

        return CarbonImmutable::parse($dataBaixa)->toDateString();
    }

    private function normalizeValoresBaixa(?float $juros, ?float $multa, ?float $desconto): array
    {
        return [
            'juros' => $juros === null ? null : round($juros, 2),
            'multa' => $multa === null ? null : round($multa, 2),
            'desconto' => $desconto === null ? null : round($desconto, 2),
        ];
    }

    private function resolveValorAjustado(float $valorOriginal, ?float $juros, ?float $multa, ?float $desconto): float
    {
        return round(
            $valorOriginal
            + ($juros ?? 0)
            + ($multa ?? 0)
            - ($desconto ?? 0),
            2
        );
    }

    /**
     * @return array<int, array{fatura: FinanceiroFatura, valor: float, descricao: ?string}>
     */
    private function resolveConsumosAdiantamento(FinanceiroFatura $faturaBaixa, array $adiantamentos): array
    {
        $normalized = $this->normalizeAdiantamentosPayload($adiantamentos);

        if ($normalized === []) {
            return [];
        }

        if ((bool) $faturaBaixa->adiantamento) {
            throw new DomainException('Não é permitido consumir adiantamento para baixar outra fatura de adiantamento.');
        }

        $result = [];

        foreach ($normalized as $item) {
            $adiantamento = $this->repository->findByUuidOrFail($item['uuid']);

            if ((string) $adiantamento->uuid === (string) $faturaBaixa->uuid) {
                throw new DomainException('A fatura de adiantamento não pode ser a mesma da baixa de destino.');
            }

            if (!(bool) $adiantamento->adiantamento) {
                throw new DomainException("A fatura {$adiantamento->uuid} não é um adiantamento.");
            }

            if ((string) $adiantamento->pessoa_uuid !== (string) $faturaBaixa->pessoa_uuid) {
                throw new DomainException('Somente adiantamentos da mesma pessoa podem ser consumidos na baixa.');
            }

            if (empty($adiantamento->data_baixa) || (float) ($adiantamento->valor_baixa ?? 0) <= 0) {
                throw new DomainException("O adiantamento {$adiantamento->uuid} ainda não sofreu baixa.");
            }

            $saldoDisponivel = $this->repository->getSaldoDisponivelAdiantamento($adiantamento);

            if ($item['valor'] > $saldoDisponivel) {
                throw new DomainException("Saldo insuficiente no adiantamento {$adiantamento->uuid}.");
            }

            $result[] = [
                'fatura' => $adiantamento,
                'valor' => $item['valor'],
                'descricao' => $item['descricao'],
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, array{fatura: FinanceiroFatura, valor: float, descricao: ?string}>  $consumos
     */
    private function registrarMovimentacoesAdiantamento(FinanceiroFatura $faturaBaixa, array $consumos): void
    {
        foreach ($consumos as $consumo) {
            $descricao = $consumo['descricao'] ?? "Consumo de adiantamento para baixa da fatura {$faturaBaixa->uuid}";

            $this->repository->createMovimentacaoAdiantamento([
                'financeiro_fatura_uuid' => $consumo['fatura']->uuid,
                'financeiro_fatura_baixa_uuid' => $faturaBaixa->uuid,
                'valor' => $consumo['valor'],
                'descricao' => $descricao,
            ]);
        }
    }

    /**
     * @return array<int, array{uuid: string, valor: float, descricao: ?string}>
     */
    private function normalizeAdiantamentosPayload(array $adiantamentos): array
    {
        $grouped = [];

        foreach ($adiantamentos as $item) {
            if (!is_array($item)) {
                continue;
            }

            $uuid = isset($item['uuid']) ? trim((string) $item['uuid']) : '';
            $valor = round((float) ($item['valor'] ?? 0), 2);
            $descricao = isset($item['descricao']) ? trim((string) $item['descricao']) : null;
            $descricao = $descricao === '' ? null : $descricao;

            if ($uuid === '' || $valor <= 0) {
                continue;
            }

            if (!isset($grouped[$uuid])) {
                $grouped[$uuid] = [
                    'uuid' => $uuid,
                    'valor' => 0.0,
                    'descricao' => $descricao,
                ];
            }

            $grouped[$uuid]['valor'] = round($grouped[$uuid]['valor'] + $valor, 2);

            if ($descricao !== null) {
                $grouped[$uuid]['descricao'] = $descricao;
            }
        }

        return array_values($grouped);
    }

    /**
     * Nesta primeira etapa, contabilizamos apenas a baixa direta sem
     * adiantamento nem ajustes, para evitar lançar caixa/liquidação
     * incorreta enquanto juros, multa e desconto não possuem regra própria.
     *
     * @param  array<int, array{fatura: FinanceiroFatura, valor: float, descricao: ?string}>  $consumosAdiantamento
     */
    private function contabilizarBaixaDiretaSeElegivel(
        FinanceiroFatura $fatura,
        float $valor,
        string $dataBaixa,
        array $consumosAdiantamento,
        array $valoresBaixa
    ): void {
        if ($consumosAdiantamento !== [] || $this->hasAjustesNaBaixa($valoresBaixa)) {
            return;
        }

        $this->contabilizacaoBaixaService->contabilizarBaixaDireta($fatura, $valor, $dataBaixa);
    }

    private function hasAjustesNaBaixa(array $valoresBaixa): bool
    {
        return round((float) ($valoresBaixa['juros'] ?? 0), 2) !== 0.0
            || round((float) ($valoresBaixa['multa'] ?? 0), 2) !== 0.0
            || round((float) ($valoresBaixa['desconto'] ?? 0), 2) !== 0.0;
    }
}
