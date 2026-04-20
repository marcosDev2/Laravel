<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RenegociarFinanceiroFaturaAction
{
    private const CONTEXT_KEYS = [
        'empresa_uuid',
        'uuid_pessoa',
        'pessoa_uuid',
        'historico_uuid',
        'categoria_financeira_uuid',
        'centro_custo_uuid',
        'conta_fluxo_uuid',
        'tipo',
        'adiantamento',
        'status_fatura_personalizado_uuid',
    ];

    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $uuids = $this->normalizeUuids($data['faturas'] ?? []);

        if ($uuids === []) {
            throw new DomainException('Informe ao menos uma fatura para renegociação.');
        }

        return DB::transaction(function () use ($uuids, $data): array {
            $faturasCarregadas = $this->repository->findByUuidsForUpdate($uuids);
            $faturas = $this->resolveFaturasNaOrdemDoPayload($uuids, $faturasCarregadas);

            $this->assertNenhumaFaturaPaga($faturas);
            $this->assertMesmoContexto($faturas);

            $taxa = round((float) $data['taxa'], 2);
            $multa = round((float) $data['multa'], 2);
            $desconto = round((float) $data['desconto'], 2);
            $saldoOriginal = round((float) $faturas->sum(fn (FinanceiroFatura $fatura) => (float) ($fatura->valor ?? 0)), 2);
            $valorTaxa = round($saldoOriginal * ($taxa / 100), 2);
            $totalRenegociado = round($saldoOriginal + $valorTaxa + $multa - $desconto, 2);
            $totalParcelas = $this->calculateTotalParcelas($data['parcelas'] ?? []);

            if ($totalRenegociado <= 0) {
                throw new DomainException('O total renegociado precisa ser maior que zero.');
            }

            if (abs($totalParcelas - $totalRenegociado) > 0.009) {
                throw new DomainException('A soma das parcelas deve ser igual ao total renegociado.');
            }

            $renegociacaoUuid = (string) Str::uuid();
            $dataRenegociacao = now();
            $dataRenegociacaoTexto = $dataRenegociacao->format('Y-m-d H:i:s');
            $faturaBase = $faturas->first();
            $parcelamentoSerial = $this->repository->reserveParcelamentoSerial();
            $faturasAntigasAtualizadas = [];
            $faturasNovas = [];

            foreach ($faturas as $fatura) {
                $observacao = $this->appendObservacao(
                    $fatura->observacao,
                    $this->resolveMarcadorRenegociacao(
                        $renegociacaoUuid,
                        $dataRenegociacaoTexto,
                        $taxa,
                        $multa,
                        $desconto
                    )
                );

                $faturasAntigasAtualizadas[] = $this->repository->update($fatura, [
                    'status' => FaturaStatus::PAGA,
                    'data_baixa' => $dataRenegociacao->toDateString(),
                    'valor_baixa' => round((float) ($fatura->valor ?? 0), 2),
                    'juros' => null,
                    'multa' => null,
                    'desconto' => null,
                    'renegociada' => true,
                    'observacao' => $observacao,
                ]);
            }

            $totalParcelasCount = count($data['parcelas']);
            foreach ($data['parcelas'] as $index => $parcela) {
                $faturasNovas[] = $this->repository->create([
                    'uuid' => (string) Str::uuid(),
                    'empresa_uuid' => $faturaBase->empresa_uuid,
                    'uuid_pessoa' => $faturaBase->uuid_pessoa,
                    'pessoa_uuid' => $faturaBase->pessoa_uuid,
                    'historico_uuid' => $faturaBase->historico_uuid,
                    'categoria_financeira_uuid' => $faturaBase->categoria_financeira_uuid,
                    'centro_custo_uuid' => $faturaBase->centro_custo_uuid,
                    'conta_fluxo_uuid' => $faturaBase->conta_fluxo_uuid,
                    'status_fatura_personalizado_uuid' => $faturaBase->status_fatura_personalizado_uuid,
                    'tipo' => $faturaBase->tipo,
                    'documento' => $faturaBase->documento,
                    'serie' => $faturaBase->serie,
                    'emissao' => $dataRenegociacao->toDateString(),
                    'lancamento' => $dataRenegociacao->toDateString(),
                    'vencimento' => $parcela['data_vencimento'],
                    'data_baixa' => null,
                    'valor_baixa' => null,
                    'juros' => null,
                    'multa' => null,
                    'desconto' => null,
                    'numero_parcela' => $index + 1,
                    'total_parcelas' => $totalParcelasCount,
                    'valor' => round((float) $parcela['valor'], 2),
                    'observacao' => $this->appendObservacao(
                        $parcela['observacao'] ?? null,
                        sprintf('[ORIGEM_RENEGOCIACAO_UUID:%s]', $renegociacaoUuid)
                    ),
                    'status' => FaturaStatus::ABERTA,
                    'adiantamento' => (bool) $faturaBase->adiantamento,
                    'renegociada' => false,
                    'parcelamento_serial' => $parcelamentoSerial,
                ]);
            }

            return [
                'data' => [
                    'renegociacao_uuid' => $renegociacaoUuid,
                    'data_renegociacao' => $dataRenegociacaoTexto,
                    'saldo_original' => $saldoOriginal,
                    'taxa' => $taxa,
                    'multa' => $multa,
                    'desconto' => $desconto,
                    'total_renegociado' => $totalRenegociado,
                    'faturas_antigas' => array_map(
                        fn (FinanceiroFatura $fatura) => $this->formatFaturaAntiga($fatura),
                        $faturasAntigasAtualizadas
                    ),
                    'faturas_novas' => array_map(
                        fn (FinanceiroFatura $fatura) => $this->formatFaturaNova($fatura),
                        $faturasNovas
                    ),
                ],
            ];
        });
    }

    /**
     * @param array<int, mixed> $faturas
     * @return array<int, string>
     */
    private function normalizeUuids(array $faturas): array
    {
        $normalized = [];

        foreach ($faturas as $uuid) {
            $value = trim((string) $uuid);

            if ($value === '' || in_array($value, $normalized, true)) {
                continue;
            }

            $normalized[] = $value;
        }

        return $normalized;
    }

    /**
     * @param array<int, string> $uuids
     */
    private function resolveFaturasNaOrdemDoPayload(array $uuids, Collection $faturas): Collection
    {
        $faturasByUuid = $faturas->keyBy('uuid');
        $ordered = collect();
        $missing = [];

        foreach ($uuids as $uuid) {
            $fatura = $faturasByUuid->get($uuid);

            if (!$fatura instanceof FinanceiroFatura) {
                $missing[] = $uuid;
                continue;
            }

            $ordered->push($fatura);
        }

        if ($missing !== []) {
            throw new DomainException('Uma ou mais faturas informadas não foram encontradas.');
        }

        return $ordered;
    }

    private function assertNenhumaFaturaPaga(Collection $faturas): void
    {
        foreach ($faturas as $fatura) {
            $statusValue = $fatura->status instanceof FaturaStatus
                ? $fatura->status->value
                : (string) $fatura->status;

            if ($statusValue === FaturaStatus::PAGA->value) {
                throw new DomainException('Não é permitido renegociar fatura paga.');
            }
        }
    }

    private function assertMesmoContexto(Collection $faturas): void
    {
        /** @var FinanceiroFatura $base */
        $base = $faturas->first();

        foreach ($faturas as $fatura) {
            foreach (self::CONTEXT_KEYS as $key) {
                $baseValue = $key === 'adiantamento'
                    ? (bool) $base->{$key}
                    : $base->{$key};
                $currentValue = $key === 'adiantamento'
                    ? (bool) $fatura->{$key}
                    : $fatura->{$key};

                if ($baseValue !== $currentValue) {
                    throw new DomainException('As faturas informadas não possuem o mesmo contexto para renegociação.');
                }
            }
        }
    }

    /**
     * @param array<int, array<string, mixed>> $parcelas
     */
    private function calculateTotalParcelas(array $parcelas): float
    {
        return round(array_reduce(
            $parcelas,
            static fn (float $carry, array $parcela) => $carry + round((float) ($parcela['valor'] ?? 0), 2),
            0.0
        ), 2);
    }

    private function resolveMarcadorRenegociacao(
        string $renegociacaoUuid,
        string $dataRenegociacao,
        float $taxa,
        float $multa,
        float $desconto
    ): string {
        return sprintf(
            '[RENEGOCIADA_EM:%s][RENEGOCIACAO_UUID:%s][TAXA:%s%%][MULTA:%s][DESCONTO:%s]',
            $dataRenegociacao,
            $renegociacaoUuid,
            number_format($taxa, 2, '.', ''),
            number_format($multa, 2, '.', ''),
            number_format($desconto, 2, '.', '')
        );
    }

    private function appendObservacao(?string $observacaoAtual, string $marcador): string
    {
        $observacaoAtual = trim((string) $observacaoAtual);

        if ($observacaoAtual === '') {
            return $marcador;
        }

        return $observacaoAtual . PHP_EOL . $marcador;
    }

    private function formatFaturaAntiga(FinanceiroFatura $fatura): array
    {
        return [
            'uuid' => $fatura->uuid,
            'serial' => $fatura->serial !== null ? (int) $fatura->serial : null,
            'status' => $fatura->status instanceof FaturaStatus ? $fatura->status->value : $fatura->status,
            'valor' => round((float) ($fatura->valor ?? 0), 2),
            'valor_baixa' => round((float) ($fatura->valor_baixa ?? 0), 2),
            'data_baixa' => $fatura->data_baixa?->toDateString() ?? (is_string($fatura->data_baixa) ? $fatura->data_baixa : null),
            'renegociada' => (bool) $fatura->renegociada,
            'observacao' => $fatura->observacao,
        ];
    }

    private function formatFaturaNova(FinanceiroFatura $fatura): array
    {
        return [
            'uuid' => $fatura->uuid,
            'serial' => $fatura->serial !== null ? (int) $fatura->serial : null,
            'parcelamento_serial' => $fatura->parcelamento_serial,
            'numero_parcela' => $fatura->numero_parcela,
            'total_parcelas' => $fatura->total_parcelas,
            'vencimento' => $fatura->vencimento,
            'valor' => round((float) ($fatura->valor ?? 0), 2),
            'status' => $fatura->status instanceof FaturaStatus ? $fatura->status->value : $fatura->status,
            'renegociada' => (bool) $fatura->renegociada,
            'observacao' => $fatura->observacao,
        ];
    }
}
