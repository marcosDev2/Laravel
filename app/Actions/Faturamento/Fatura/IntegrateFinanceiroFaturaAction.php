<?php

namespace App\Actions\Faturamento\Fatura;

use App\Enums\FaturaStatus;
use App\Enums\HistoricoTipo;
use App\Models\Faturamento\Fatura;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Faturamento\FaturaFinanceiroRepository;
use App\Repositories\Faturamento\FaturaRepository;
use App\Services\Faturamento\ParametroFaturaFinanceiroValidator;
use DomainException;
use Illuminate\Support\Carbon;

class IntegrateFinanceiroFaturaAction
{
    public function __construct(
        private readonly FinanceiroFaturaRepository $financeiroFaturaRepository,
        private readonly FaturaFinanceiroRepository $faturaFinanceiroRepository,
        private readonly FaturaRepository $faturaRepository,
        private readonly ParametroFaturaFinanceiroValidator $parametroFaturaFinanceiroValidator,
    ) {
    }

    public function execute(Fatura $fatura): Fatura
    {
        $fatura->loadMissing([
            'parametroFatura',
            'pessoa.pessoaEmpresa',
            'planoPagamento',
        ]);

        if (!$fatura->parametroFatura) {
            throw new DomainException('Parametro de faturamento nao encontrado para integracao financeira.');
        }

        if (!$fatura->pessoa?->pessoaEmpresa?->uuid) {
            throw new DomainException('Empresa financeira nao encontrada para a pessoa faturada.');
        }

        if (!$fatura->planoPagamento) {
            throw new DomainException('Plano de pagamento nao encontrado para a fatura.');
        }

        $this->parametroFaturaFinanceiroValidator->validateParametro($fatura->parametroFatura);

        $suffix = $fatura->tipo === 'LANCAMENTO' ? 'lancamento' : 'consumo';
        $historicoTipo = $fatura->tipo === 'LANCAMENTO' ? HistoricoTipo::ENTRADA : HistoricoTipo::SAIDA;
        $valorTotal = $this->resolveValorFinanceiro($fatura);
        $totalParcelas = max(1, (int) ($fatura->planoPagamento->parcela_quantidade ?? 1));
        $prazoParcela = max(0, (int) ($fatura->planoPagamento->parcela_prazo ?? 0));
        $valoresParcelas = $this->splitAmount($valorTotal, $totalParcelas);
        $parcelamentoSerial = $this->financeiroFaturaRepository->reserveParcelamentoSerial();
        $baseDate = Carbon::parse($fatura->data)->startOfDay();
        $primeiraParcela = null;

        $empresaFinanceira = $fatura->pessoa->pessoaEmpresa;

        foreach ($valoresParcelas as $index => $valorParcela) {
            $numeroParcela = $index + 1;
            $vencimento = $baseDate->copy()
                ->addDays($prazoParcela * $numeroParcela)
                ->toDateString();

            $financeiroFatura = $this->financeiroFaturaRepository->create([
                'empresa_uuid' => $empresaFinanceira->uuid,
                'uuid_pessoa' => $empresaFinanceira->pessoa_uuid,
                'pessoa_uuid' => $fatura->pessoa_uuid,
                'historico_uuid' => $fatura->parametroFatura->{"historico_uuid_{$suffix}"},
                'categoria_financeira_uuid' => $fatura->parametroFatura->{"categoria_financeira_uuid_{$suffix}"},
                'centro_custo_uuid' => $fatura->parametroFatura->{"centro_custo_uuid_{$suffix}"},
                'conta_fluxo_uuid' => $fatura->parametroFatura->{"conta_fluxo_uuid_{$suffix}"},
                'tipo' => $historicoTipo->value,
                'documento' => sprintf(
                    'FAT-%s-%s-%d/%d',
                    $fatura->serial,
                    $fatura->tipo,
                    $numeroParcela,
                    $totalParcelas
                ),
                'serie' => null,
                'emissao' => $baseDate->toDateString(),
                'lancamento' => $baseDate->toDateString(),
                'vencimento' => $vencimento,
                'numero_parcela' => $numeroParcela,
                'total_parcelas' => $totalParcelas,
                'valor' => $valorParcela,
                'status' => FaturaStatus::ABERTA->value,
                'adiantamento' => false,
                'parcelamento_serial' => $parcelamentoSerial,
            ]);

            $this->faturaFinanceiroRepository->create([
                'fatura_uuid' => $fatura->uuid,
                'financeiro_fatura_uuid' => $financeiroFatura->uuid,
            ]);

            if ($primeiraParcela === null) {
                $primeiraParcela = $financeiroFatura;
            }
        }

        if ($primeiraParcela === null) {
            throw new DomainException('Nao foi possivel criar as parcelas financeiras da fatura.');
        }

        return $this->faturaRepository->update($fatura, [
            'financeiro_integrado' => true,
            'financeiro_fatura_uuid' => $primeiraParcela->uuid,
            'data_vencimento' => $primeiraParcela->vencimento,
        ]);
    }

    private function resolveValorFinanceiro(Fatura $fatura): float
    {
        if ($fatura->tipo === 'LANCAMENTO') {
            return round((float) $fatura->valor_final, 2);
        }

        return round((float) $fatura->valor_bruto - (float) $fatura->valor_taxa, 2);
    }

    /**
     * @return array<int, float>
     */
    private function splitAmount(float $valorTotal, int $totalParcelas): array
    {
        $valorEmCentavos = (int) round($valorTotal * 100);
        $valorBase = intdiv($valorEmCentavos, $totalParcelas);
        $restante = $valorEmCentavos - ($valorBase * $totalParcelas);
        $parcelas = [];

        for ($index = 0; $index < $totalParcelas; $index++) {
            $parcelaEmCentavos = $valorBase;

            if ($index === $totalParcelas - 1) {
                $parcelaEmCentavos += $restante;
            }

            $parcelas[] = round($parcelaEmCentavos / 100, 2);
        }

        return $parcelas;
    }
}
