<?php

namespace App\Actions\Lancamento\Produtos\Frete;

use App\Actions\Lancamento\Contratos\ConsomeLancamentoProdutoInterface;
use App\Actions\Lancamento\Core\ConsumirLancamentoPadraoAction;
use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ConsumirLancamentoFreteAction implements ConsomeLancamentoProdutoInterface
{
    public function __construct(
        private readonly ConsumirLancamentoPadraoAction $core,
    ) {}

    public function execute(ConsumoLancamentoData $data): array
    {
        $item = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
            ->join('crm.transportadora as t', 't.pessoa_uuid', '=', 'li.transportadora_uuid')
            ->join('crm.pessoa as p', 'p.uuid', '=', 't.pessoa_uuid')
            ->select([
                'li.uuid',
                'li.valor',
                'li.peso_chegada as peso_chegada_atual',
                'li.lancamento_status',
                'li.tipo_documento_uuid',
                'td.nome as tipo_documento_nome',
                'td.sigla as tipo_documento_sigla',
                'l.numero_doc',
                'l.produto_uuid',
                't.pessoa_uuid as transportadora_uuid',
                'p.cpf_cnpj',
            ])
            ->where('li.uuid', $data->lancamentoItemUuid)
            ->first();

        if ($item === null) {
            throw new RuntimeException('O lancamento informado nao existe.');
        }

        $hasOperacao = DB::table('lancamento.operacoes')
            ->where('lancamento_item_uuid', $data->lancamentoItemUuid)
            ->exists();

        if (in_array((string) $item->lancamento_status, ['A', 'C'], true) || $hasOperacao) {
            throw new RuntimeException('Esse lancamento ja foi consumido.');
        }

        $isSaldo = $this->isSaldoDocument((string) $item->tipo_documento_nome, (string) $item->tipo_documento_sigla);
        $pesoChegadaAtual = $item->peso_chegada_atual !== null ? (float) $item->peso_chegada_atual : null;

        if ($isSaldo && $data->pesoChegada === null && $pesoChegadaAtual === null) {
            throw new RuntimeException('O documento saldo nao possui peso de chegada informado na liberacao da transportadora.');
        }

        if (! $isSaldo && $data->pesoChegada !== null) {
            throw new RuntimeException('Peso de chegada so e permitido quando o tipo do documento e saldo.');
        }

        return $this->core->execute($item, $data);
    }

    private function isSaldoDocument(string $nome, string $sigla): bool
    {
        return strtoupper(trim($nome)) === 'SALDO' || strtoupper(trim($sigla)) === 'SD';
    }
}
