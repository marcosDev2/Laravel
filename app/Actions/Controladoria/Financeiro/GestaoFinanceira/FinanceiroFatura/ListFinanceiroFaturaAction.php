<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\FaturaStatus;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ListFinanceiroFaturaAction
{
    public function __construct(
        private readonly FinanceiroFaturaRepository $repository,
        private readonly ParametroPorEmpresaRepository $parametroPorEmpresaRepository
    )
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $paginator = $this->repository->paginate($params);
        $seriaisOrigemRemanescente = $this->resolveSeriaisOrigemRemanescente($paginator);

        $uuidPessoasEmpresa = $paginator->getCollection()
            ->pluck('uuid_pessoa')
            ->filter(static fn ($uuid) => is_string($uuid) && trim($uuid) !== '')
            ->values()
            ->all();
        $taxasPorEmpresa = $this->parametroPorEmpresaRepository->getTaxasByUuidPessoas($uuidPessoasEmpresa);

        $pessoaUuids = $paginator->getCollection()
            ->pluck('pessoa_uuid')
            ->filter(static fn ($uuid) => is_string($uuid) && trim($uuid) !== '')
            ->values()
            ->all();
        $adiantamentosPorPessoa = $this->repository->getAdiantamentoCountByPessoa($pessoaUuids);

        $collection = $paginator->getCollection()->map(function (FinanceiroFatura $fatura) use ($adiantamentosPorPessoa, $taxasPorEmpresa, $seriaisOrigemRemanescente) {
            $totalPessoa = is_string($fatura->pessoa_uuid)
                ? (int) ($adiantamentosPorPessoa[$fatura->pessoa_uuid] ?? 0)
                : 0;
            $adiantamentoDaFaturaAtual = (bool) $fatura->adiantamento;
            $temOutraFaturaComAdiantamento = $totalPessoa > ($adiantamentoDaFaturaAtual ? 1 : 0);
            $isAtrasada = $this->isAtrasada($fatura);
            $status = $this->resolveStatus($fatura, $isAtrasada);
            [$faturaRemanescente, $faturaOrigemUuid, $faturaOrigemSerial] = $this->resolveOrigemRemanescente($fatura->observacao);
            $faturaOrigemSerial = $faturaOrigemSerial
                ?? ($faturaOrigemUuid !== null ? ($seriaisOrigemRemanescente[strtolower($faturaOrigemUuid)] ?? null) : null);
            $parametrosEmpresa = is_string($fatura->uuid_pessoa)
                ? ($taxasPorEmpresa[$fatura->uuid_pessoa] ?? null)
                : null;
            $taxaJuros = is_array($parametrosEmpresa) ? ($parametrosEmpresa['taxa_juros'] ?? null) : null;
            $taxaMulta = is_array($parametrosEmpresa) ? ($parametrosEmpresa['taxa_multa'] ?? null) : null;

            return [
                'id' => $fatura->parcelamento_serial,
                'uuid' => $fatura->uuid,
                'uuid_pessoa' => $fatura->uuid_pessoa,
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
                'renegociada' => (bool) $fatura->renegociada,
                'fatura_remanescente' => $faturaRemanescente,
                'fatura_origem_uuid' => $faturaOrigemUuid,
                'fatura_origem_serial' => $faturaOrigemSerial,
                'tem_adiantamento' => $temOutraFaturaComAdiantamento,
                'valor_juros' => $this->resolveValorJuros($fatura, $isAtrasada, $taxaJuros),
                'valor_multa' => $this->resolveValorMulta($isAtrasada, $taxaMulta),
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

        if ($fatura->relationLoaded('historico') && $fatura->historico) {
            return $fatura->historico->descricao;
        }

        return $fatura->uuid;
    }

    private function resolveStatus(FinanceiroFatura $fatura, bool $isAtrasada): ?string
    {
        $status = $fatura->status instanceof FaturaStatus
            ? $fatura->status->value
            : (is_string($fatura->status) ? $fatura->status : null);

        if ($isAtrasada) {
            return 'V';
        }

        return $status;
    }

    private function isAtrasada(FinanceiroFatura $fatura): bool
    {
        $status = $fatura->status instanceof FaturaStatus
            ? $fatura->status->value
            : (is_string($fatura->status) ? $fatura->status : null);

        if ($status !== FaturaStatus::ABERTA->value) {
            return false;
        }

        if (empty($fatura->vencimento)) {
            return false;
        }

        return Carbon::parse($fatura->vencimento)->lt(Carbon::today());
    }

    private function resolveValorMulta(bool $isAtrasada, ?float $taxaMulta): ?float
    {
        if ($taxaMulta === null) {
            return null;
        }

        return $isAtrasada ? $taxaMulta : 0.0;
    }

    private function resolveValorJuros(FinanceiroFatura $fatura, bool $isAtrasada, ?float $taxaJuros): ?float
    {
        if ($taxaJuros === null) {
            return null;
        }

        if (!$isAtrasada) {
            return 0.0;
        }

        if ($fatura->valor === null) {
            return null;
        }

        return round(((float) $fatura->valor) * ($taxaJuros / 100), 2);
    }

    private function resolveStatusPersonalizado(FinanceiroFatura $fatura, ?string $status): ?string
    {
        if ($status === FaturaStatus::PAGA->value) {
            return 'pago';
        }

        if ($fatura->relationLoaded('statusPersonalizado') && $fatura->statusPersonalizado) {
            return $fatura->statusPersonalizado->descricao;
        }

        return null;
    }

    /**
     * @return array{0: bool, 1: ?string, 2: ?int}
     */
    private function resolveOrigemRemanescente(?string $observacao): array
    {
        if (!is_string($observacao) || trim($observacao) === '') {
            return [false, null, null];
        }

        if (!preg_match('/\[REMANESCENTE_BAIXA_ORIGEM:([^\]]+)\]/i', $observacao, $matches)) {
            return [false, null, null];
        }

        $uuidOrigem = trim((string) ($matches[1] ?? ''));
        if ($uuidOrigem === '' || !Str::isUuid($uuidOrigem)) {
            return [false, null, null];
        }

        return [true, $uuidOrigem, $this->resolveOrigemRemanescenteSerial($observacao)];
    }

    private function resolveOrigemRemanescenteSerial(?string $observacao): ?int
    {
        if (!is_string($observacao) || trim($observacao) === '') {
            return null;
        }

        if (!preg_match('/\[REMANESCENTE_BAIXA_ORIGEM_SERIAL:(\d+)\]/i', $observacao, $matches)) {
            return null;
        }

        $serial = (int) ($matches[1] ?? 0);

        return $serial > 0 ? $serial : null;
    }

    /**
     * @return array<string, int>
     */
    private function resolveSeriaisOrigemRemanescente(LengthAwarePaginator $paginator): array
    {
        $origens = [];

        foreach ($paginator->getCollection() as $fatura) {
            [, $faturaOrigemUuid, $faturaOrigemSerial] = $this->resolveOrigemRemanescente($fatura->observacao);

            if ($faturaOrigemUuid !== null && $faturaOrigemSerial === null) {
                $origens[] = $faturaOrigemUuid;
            }
        }

        return $this->repository->getSerialsByUuids($origens);
    }
}
