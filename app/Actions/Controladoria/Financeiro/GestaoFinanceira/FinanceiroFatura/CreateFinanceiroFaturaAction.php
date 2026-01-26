<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;


use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Historico;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

class CreateFinanceiroFaturaAction
{

    public function execute(array $data): Collection
    {
        return DB::transaction(function () use ($data) {
            $pessoaId = Pessoa::where('uuid', $data['pessoa_uuid'])->firstOrFail()->id;
            $empresaId = Empresa::where('uuid', $data['empresa_uuid'])->firstOrFail()->id;
            $historicoId = Historico::where('uuid', $data['historico_uuid'])->firstOrFail()->id;
            $centroCustoId = CentroDeCusto::where('uuid', $data['centro_custo_uuid'])->firstOrFail()->id;
            $contaFluxoId = PlanoDeContas::where('uuid', $data['conta_fluxo_uuid'])->firstOrFail()->id;
            $categoriaFinanceiraId = FinanceiroCategoria::where('uuid', $data['categoria_financeira_uuid'])->firstOrFail()->id;

            $totalParcelas = count($data['parcelas']);
            $createdFaturas = new Collection();

            foreach ($data['parcelas'] as $index => $parcela) {
                $numeroParcela = $index + 1;

                $fatura = FinanceiroFatura::create([
                    'uuid' => (string) Str::uuid(),
                    'pessoa_id' => $pessoaId,
                    'empresa_id' => $empresaId,
                    'historico_id' => $historicoId,
                    'centro_custo_id' => $centroCustoId,
                    'conta_fluxo_id' => $contaFluxoId,
                    'categoria_financeira_id' => $categoriaFinanceiraId,
                    'documento' => $data['documento'],
                    'serie' => $data['serie'] ?? null,
                    'emissao' => $data['data_emissao'],
                    'lancamento' => $data['data_lancamento'],
                    'vencimento' => $parcela['data_vencimento'],
                    'valor' => $parcela['valor'],
                    'observacao' => $parcela['observacao'] ?? null,
                    'numero_parcela' => $numeroParcela,
                    'total_parcelas' => $totalParcelas,
                    'status' => 'A', // Default status
                ]);
                $createdFaturas->push($fatura);
            }

            return $createdFaturas;
        });
    }
}
