<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BaixaFinanceiroFaturaAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(
        string $uuid,
        float $valorPago,
        ?string $dataBaixa = null,
        ?float $juros = null,
        ?float $multa = null,
        ?float $desconto = null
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

        if ($valorPago <= 0) {
            throw new DomainException('Valor pago precisa ser maior que zero.');
        }

        if ($valorAjustado <= 0) {
            throw new DomainException('Valor ajustado da baixa precisa ser maior que zero.');
        }

        if ($valorPago >= $valorAjustado) {
            $quitada = $this->repository->update($fatura, [
                'status' => FaturaStatus::PAGA,
                'data_baixa' => $dataBaixaValue,
                'valor_baixa' => $valorAjustado,
                'juros' => $valoresBaixa['juros'],
                'multa' => $valoresBaixa['multa'],
                'desconto' => $valoresBaixa['desconto'],
            ]);

            return [
                'tipo_baixa' => 'completa',
                'fatura' => $quitada->fresh(),
            ];
        }

        $valorRestante = round($valorAjustado - $valorPago, 2);

        if ($valorRestante <= 0) {
            $quitada = $this->repository->update($fatura, [
                'status' => FaturaStatus::PAGA,
                'data_baixa' => $dataBaixaValue,
                'valor_baixa' => $valorAjustado,
                'juros' => $valoresBaixa['juros'],
                'multa' => $valoresBaixa['multa'],
                'desconto' => $valoresBaixa['desconto'],
            ]);

            return [
                'tipo_baixa' => 'completa',
                'fatura' => $quitada->fresh(),
            ];
        }

        return DB::transaction(function () use ($fatura, $valorRestante, $dataBaixaValue, $valorPago, $valoresBaixa) {
            $quitada = $this->repository->update($fatura, [
                'status' => FaturaStatus::PAGA,
                'data_baixa' => $dataBaixaValue,
                'valor_baixa' => $valorPago,
                'juros' => $valoresBaixa['juros'],
                'multa' => $valoresBaixa['multa'],
                'desconto' => $valoresBaixa['desconto'],
            ]);

            $novaFatura = $this->repository->create($this->replicatePayload($fatura, $valorRestante));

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
            'observacao' => $fatura->observacao,
            'status' => FaturaStatus::ABERTA,
            'adiantamento' => $fatura->adiantamento,
            'parcelamento_serial' => $fatura->parcelamento_serial,
        ];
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
}
