<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Controladoria\ParametroGlobalRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class ListFinanceiroFaturaAction
{
    public function __construct(
        private readonly FinanceiroFaturaRepository $repository,
        private readonly ParametroGlobalRepository $parametroGlobalRepository
    )
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $paginator = $this->repository->paginate($params);
        $parametroGlobal = $this->parametroGlobalRepository->first();
        $valorJuros = $parametroGlobal !== null ? (float) $parametroGlobal->taxa_juros : null;
        $valorMulta = $parametroGlobal !== null ? (float) $parametroGlobal->taxa_multa : null;
        $pessoaUuids = $paginator->getCollection()
            ->pluck('pessoa_uuid')
            ->filter(static fn ($uuid) => is_string($uuid) && trim($uuid) !== '')
            ->values()
            ->all();
        $adiantamentosPorPessoa = $this->repository->getAdiantamentoCountByPessoa($pessoaUuids);

        $collection = $paginator->getCollection()->map(function (FinanceiroFatura $fatura) use ($adiantamentosPorPessoa, $valorJuros, $valorMulta) {
            $totalPessoa = is_string($fatura->pessoa_uuid)
                ? (int) ($adiantamentosPorPessoa[$fatura->pessoa_uuid] ?? 0)
                : 0;
            $adiantamentoDaFaturaAtual = (bool) $fatura->adiantamento;
            $temOutraFaturaComAdiantamento = $totalPessoa > ($adiantamentoDaFaturaAtual ? 1 : 0);
            $status = $this->resolveStatus($fatura);

            return [
                'id' => $fatura->parcelamento_serial,
                'uuid' => $fatura->uuid,
                'pessoa_uuid' => $fatura->pessoa_uuid,
                'numero_fatura' => $fatura->serial !== null ? (int) $fatura->serial : null,
                'parcelamento_serial' => $fatura->parcelamento_serial,
                'emissao' => $this->formatDate($fatura->emissao),
                'vencimento' => $this->formatDate($fatura->vencimento),
                'documento' => $fatura->documento,
                'parcela' => $this->formatParcela($fatura->numero_parcela, $fatura->total_parcelas),
                'nome' => $this->resolveNome($fatura),
                'conta_fluxo_uuid' => $fatura->conta_fluxo_uuid,
                'valor' => $fatura->valor !== null ? (float) $fatura->valor : null,
                'valor_pago' => $fatura->valor_baixa !== null ? (float) $fatura->valor_baixa : null,
                'status' => $status,
                'status_fatura_personalizado_uuid' => $fatura->status_fatura_personalizado_uuid,
                'status_fatura_personalizado' => $this->resolveStatusPersonalizado($fatura, $status),
                'tipo' => $fatura->tipo,
                'adiantamento' => (bool) $fatura->adiantamento,
                'tem_adiantamento' => $temOutraFaturaComAdiantamento,
                'valor_juros' => $valorJuros,
                'valor_multa' => $valorMulta,
                'anexo' => ((int) ($fatura->anexos_count ?? 0)) > 0,
                'anotacao' => ((int) ($fatura->anotacoes_count ?? 0)) > 0,
            ];
        });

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

    private function resolveStatusPersonalizado(FinanceiroFatura $fatura, ?string $status): ?string
    {
        if ($status === FaturaStatus::PAGA->value) {
            return 'pago';
        }

        return $fatura->statusPersonalizado?->descricao;
    }
}
