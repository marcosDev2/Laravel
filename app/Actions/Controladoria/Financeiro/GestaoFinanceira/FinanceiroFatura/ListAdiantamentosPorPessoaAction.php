<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Illuminate\Support\Carbon;

class ListAdiantamentosPorPessoaAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(array $filters): array
    {
        $pessoaUuid = (string) $filters['uuid_pessoa'];
        $faturas = $this->repository
            ->listAdiantamentosByPessoaUuid($pessoaUuid)
            ->map(function (FinanceiroFatura $fatura): array {
                $valorAdiantamento = round((float) ($fatura->valor ?? 0), 2);
                $saldoDisponivel = $this->repository->getSaldoDisponivelAdiantamento($fatura);
                $valorUtilizado = round(max(0, $valorAdiantamento - $saldoDisponivel), 2);
                $foiBaixado = $this->resolveFoiBaixado($fatura);
                $podeUtilizar = $foiBaixado && $saldoDisponivel > 0;

                return [
                    'uuid' => $fatura->uuid,
                    'pessoa_uuid' => $fatura->pessoa_uuid,
                    'numero_fatura' => $fatura->serial !== null ? (int) $fatura->serial : null,
                    'parcelamento_serial' => $fatura->parcelamento_serial,
                    'documento' => $fatura->documento,
                    'emissao' => $this->formatDate($fatura->emissao),
                    'vencimento' => $this->formatDate($fatura->vencimento),
                    'valor' => $fatura->valor !== null ? (float) $fatura->valor : null,
                    'valor_pago' => $fatura->valor_baixa !== null ? (float) $fatura->valor_baixa : null,
                    'valor_utilizado' => $valorUtilizado,
                    'saldo_disponivel' => $saldoDisponivel,
                    'foi_baixado' => $foiBaixado,
                    'pode_utilizar' => $podeUtilizar,
                    'status' => $this->resolveStatus($fatura),
                    'status_fatura_personalizado_uuid' => $fatura->status_fatura_personalizado_uuid,
                    'status_fatura_personalizado' => $fatura->statusPersonalizado?->descricao,
                    'tipo' => $fatura->tipo,
                    'adiantamento' => (bool) $fatura->adiantamento,
                ];
            })
            ->filter(fn (array $fatura) => (bool) ($fatura['foi_baixado'] ?? false))
            ->values();

        return [
            'data' => $faturas->all(),
        ];
    }

    private function formatDate(mixed $date): ?string
    {
        if (!$date) {
            return null;
        }

        return Carbon::parse($date)->format('d/m/Y');
    }

    private function resolveStatus(FinanceiroFatura $fatura): ?string
    {
        if ($fatura->status instanceof FaturaStatus) {
            return $fatura->status->value;
        }

        return is_string($fatura->status) ? $fatura->status : null;
    }

    private function resolveFoiBaixado(FinanceiroFatura $fatura): bool
    {
        if ($fatura->data_baixa !== null) {
            return true;
        }

        if (round((float) ($fatura->valor_baixa ?? 0), 2) > 0) {
            return true;
        }

        if ($fatura->status instanceof FaturaStatus) {
            return $fatura->status === FaturaStatus::PAGA;
        }

        return (string) $fatura->status === FaturaStatus::PAGA->value;
    }

}
