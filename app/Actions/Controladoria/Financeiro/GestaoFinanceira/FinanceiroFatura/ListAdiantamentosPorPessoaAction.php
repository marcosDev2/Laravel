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
        $faturas = $this->repository->listAdiantamentosByPessoaUuid($pessoaUuid);

        return [
            'data' => $faturas->map(fn (FinanceiroFatura $fatura) => [
                'uuid' => $fatura->uuid,
                'pessoa_uuid' => $fatura->pessoa_uuid,
                'numero_fatura' => $fatura->serial !== null ? (int) $fatura->serial : null,
                'parcelamento_serial' => $fatura->parcelamento_serial,
                'documento' => $fatura->documento,
                'emissao' => $this->formatDate($fatura->emissao),
                'vencimento' => $this->formatDate($fatura->vencimento),
                'valor' => $fatura->valor !== null ? (float) $fatura->valor : null,
                'valor_pago' => $fatura->valor_baixa !== null ? (float) $fatura->valor_baixa : null,
                'status' => $this->resolveStatus($fatura),
                'status_fatura_personalizado_uuid' => $fatura->status_fatura_personalizado_uuid,
                'status_fatura_personalizado' => $fatura->statusPersonalizado?->descricao,
                'tipo' => $fatura->tipo,
                'adiantamento' => (bool) $fatura->adiantamento,
            ])->values()->all(),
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
}
