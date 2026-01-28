<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;


class ListFinanceiroFaturaAction
{
    public function execute(array $params = []): array
    {
        $perPage = $params['per_page'] ?? 15;
        $paginator = FinanceiroFatura::with([
            'empresa.pessoa',
            'pessoa',
            'historico',
        ])->paginate($perPage);

        $collection = $paginator->getCollection()->map(fn (FinanceiroFatura $fatura) => [
            'id' => $fatura->id,
            'uuid' => $fatura->uuid,
            'emissao' => $this->formatDate($fatura->emissao),
            'vencimento' => $this->formatDate($fatura->vencimento),
            'documento' => $fatura->documento,
            'parcela' => $this->formatParcela($fatura->numero_parcela, $fatura->total_parcelas),
            'nome' => $this->resolveNome($fatura),
            'valor' => $fatura->valor !== null ? (float) $fatura->valor : null,
            'status' => $fatura->status,
            'tipo' => $fatura->tipo,
            'adiantamento' => (bool) $fatura->adiantamento,
        ]);

        return [
            'data' => $collection,
            'meta' => $this->meta($paginator),
        ];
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
        $empresa = $fatura->relationLoaded('empresa') ? $fatura->empresa : null;
        if ($empresa) {
            if ($empresa->relationLoaded('pessoa') && $empresa->pessoa?->nome) {
                return $empresa->pessoa->nome;
            }

            return $empresa->nome
                ?? $empresa->nome_fantasia
                ?? $empresa->razao_social;
        }

        $pessoa = $fatura->relationLoaded('pessoa') ? $fatura->pessoa : null;
        if ($pessoa) {
            return $pessoa->nome ?? $pessoa->razao_social;
        }

        return $fatura->historico?->descricao ?? $fatura->uuid;
    }

    private function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'from' => $paginator->firstItem(),
            'last_page' => $paginator->lastPage(),
            'path' => $paginator->path(),
            'per_page' => $paginator->perPage(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];
    }
}
