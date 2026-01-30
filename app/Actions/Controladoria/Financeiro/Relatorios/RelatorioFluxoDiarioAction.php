<?php

namespace App\Actions\Controladoria\Financeiro\Relatorios;

use App\Enums\FaturaStatus;
use App\Enums\HistoricoTipo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class RelatorioFluxoDiarioAction
{
    /**
     * @param  array{start_date: string, end_date: string}  $params
     */
    public function execute(array $params): array
    {
        $inicio = CarbonImmutable::parse($params['start_date'])->startOfDay();
        $fim = CarbonImmutable::parse($params['end_date'])->startOfDay();

        if ($fim->lt($inicio)) {
            [$inicio, $fim] = [$fim, $inicio];
        }

        $receitas = $this->collectTotals($inicio, $fim, HistoricoTipo::ENTRADA->value);
        $despesas = $this->collectTotals($inicio, $fim, HistoricoTipo::SAIDA->value);

        $periodo = CarbonPeriod::create($inicio, $fim);
        $dias = [];

        foreach ($periodo as $dia) {
            $chave = $dia->toDateString();
            $dias[] = [
                'data' => $chave,
                'receita' => [
                    'realizado' => $receitas[$chave] ?? 0.0,
                ],
                'despesa' => [
                    'saldo' => $despesas[$chave] ?? 0.0,
                ],
            ];
        }

        return ['data' => $dias];
    }

    /**
     * @return array<string, float>
     */
    private function collectTotals(CarbonImmutable $inicio, CarbonImmutable $fim, int $tipo): array
    {
        return FinanceiroFatura::query()
            ->selectRaw('data_baixa::date as dia')
            ->selectRaw('COALESCE(SUM(valor_baixa), 0) as total')
            ->whereNotNull('data_baixa')
            ->where('status', FaturaStatus::PAGA)
            ->where('tipo', $tipo)
            ->whereBetween('data_baixa', [$inicio->toDateString(), $fim->toDateString()])
            ->groupBy(DB::raw('data_baixa::date'))
            ->get()
            ->mapWithKeys(function ($row) {
                return [$row->dia => (float) $row->total];
            })
            ->all();
    }
}
