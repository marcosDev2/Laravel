<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class ListFinanceiroFaturaAction
{
    public function __construct(private readonly FinanceiroFaturaRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $paginator = $this->repository->paginate($params);

        $collection = $paginator->getCollection()->map(fn (FinanceiroFatura $fatura) => [
            'id' => $fatura->parcelamento_serial,
            'uuid' => $fatura->uuid,
            'serial' => $fatura->serial !== null ? (int) $fatura->serial : null,
            'parcelamento_serial' => $fatura->parcelamento_serial,
            'emissao' => $this->formatDate($fatura->emissao),
            'vencimento' => $this->formatDate($fatura->vencimento),
            'documento' => $fatura->documento,
            'parcela' => $this->formatParcela($fatura->numero_parcela, $fatura->total_parcelas),
            'nome' => $this->resolveNome($fatura),
            'valor' => $fatura->valor !== null ? (float) $fatura->valor : null,
            'valor_pago' => $fatura->valor_baixa !== null ? (float) $fatura->valor_baixa : null,
            'status' => $this->resolveStatus($fatura),
            'status_fatura_personalizado_uuid' => $fatura->status_fatura_personalizado_uuid,
            'status_fatura_personalizado' => $fatura->statusPersonalizado?->descricao,
            'tipo' => $fatura->tipo,
            'adiantamento' => (bool) $fatura->adiantamento,
            'anexo' => ((int) ($fatura->anexos_count ?? 0)) > 0,
            'anotacao' => ((int) ($fatura->anotacoes_count ?? 0)) > 0,
        ]);

        $paginator->setCollection($collection);

        return $paginator;
    }

    private function formatDate($date): ?string
    {
        if (!$date) {
            return null;
        }

        return Carbon::parse($date)->format('d/m/Y');
    }

    private function formatParcela(?int $numero, ?int $total): string
    {
        $numero = $numero ?? 1;
        $total = $total ?? $numero;

        return sprintf('%d/%d', $numero, max($total, 1));
    }

    private function resolveNome(FinanceiroFatura $fatura): ?string
    {
        $pessoa = $fatura->relationLoaded('pessoa') ? $fatura->pessoa : null;
        if ($pessoa) {
            return $pessoa->nome ?? $pessoa->razao_social;
        }

        $empresa = $fatura->relationLoaded('empresa') ? $fatura->empresa : null;
        if ($empresa) {
            return $empresa->nome
                ?? $empresa->razao_social
                ?? $empresa->nome_fantasia
                ?? ($empresa->relationLoaded('pessoa') ? $empresa->pessoa?->nome : null);
        }

        return $fatura->historico?->descricao ?? $fatura->uuid;
    }

    private function resolveStatus(FinanceiroFatura $fatura): ?string
    {
        $status = $fatura->status instanceof FaturaStatus
            ? $fatura->status->value
            : (is_string($fatura->status) ? $fatura->status : null);

        if (
            $status === FaturaStatus::ABERTA->value
            && !empty($fatura->vencimento)
            && Carbon::parse($fatura->vencimento)->lt(Carbon::today())
        ) {
            return 'V';
        }

        return $status;
    }
}
