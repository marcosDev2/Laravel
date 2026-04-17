<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use App\Services\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoPorOperacaoPadraoService;
use DomainException;

class TestContabilizacaoRotinaAction
{
    // UUID do vínculo em controladoria.operacao_padrao_empresa para a rotina de teste.
    // O histórico/contas usados no lançamento vêm do vínculo operacao_padrao_empresa.
    private const OPERACAO_PADRAO_EMPRESA_ROTINA_TESTE_UUID = 'fa4cc995-9aca-4d93-8f28-349ed6302e39';

    public function __construct(private readonly ContabilizacaoPorOperacaoPadraoService $contabilizacaoService)
    {
    }

    public function execute(array $payload): array
    {
        $operacaoPadraoUuid = $this->resolveOperacaoPadraoUuid();

        $lancamento = $this->contabilizacaoService->contabilizar([
            'uuid_pessoa' => $payload['uuid_pessoa'],
            'pessoa_uuid' => $payload['pessoa_uuid'] ?? null,
            'operacao_padrao_empresa_uuid' => $operacaoPadraoUuid,
            'valor' => (float) $payload['valor_a_contabilizar'],
            'data_lancamento' => $payload['data_lancamento'] ?? now()->toDateString(),
            'documento' => $payload['documento'] ?? null,
        ]);

        if (!$lancamento->relationLoaded('detalhes')) {
            $lancamento->loadMissing('detalhes');
        }

        $debito = $lancamento->detalhes->firstWhere('tipo_lancamento_detalhado', LancamentoDetalhado::TIPO_DEBITO);
        $credito = $lancamento->detalhes->firstWhere('tipo_lancamento_detalhado', LancamentoDetalhado::TIPO_CREDITO);

        if (!$debito || !$credito) {
            throw new DomainException('Lançamento gerado sem par de débito/crédito.');
        }

        return [
            'data' => [
                'operacao_padrao_uuid_utilizada' => $operacaoPadraoUuid,
                'uuid_pessoa' => $lancamento->relationLoaded('empresa') && $lancamento->empresa
                    ? $lancamento->empresa->pessoa_uuid
                    : ($payload['uuid_pessoa'] ?? null),
                'lancamento_uuid' => $lancamento->uuid,
                'valor_a_contabilizar' => (float) $payload['valor_a_contabilizar'],
                'historico_uuid_utilizado' => $debito->historico_uuid,
                'conta_debito_uuid_utilizada' => $debito->conta_uuid,
                'conta_credito_uuid_utilizada' => $credito->conta_uuid,
                'detalhes' => $lancamento->detalhes->map(fn (LancamentoDetalhado $detalhe) => [
                    'tipo' => (int) $detalhe->tipo_lancamento_detalhado === LancamentoDetalhado::TIPO_DEBITO ? 'D' : 'C',
                    'conta_uuid' => $detalhe->conta_uuid,
                    'historico_uuid' => $detalhe->historico_uuid,
                    'valor' => (string) $detalhe->valor,
                ])->values()->all(),
            ],
        ];
    }

    protected function resolveOperacaoPadraoUuid(): string
    {
        if (self::OPERACAO_PADRAO_EMPRESA_ROTINA_TESTE_UUID === '00000000-0000-0000-0000-000000000000') {
            throw new DomainException('Defina a OPERACAO_PADRAO_EMPRESA_ROTINA_TESTE_UUID no código da rotina.');
        }

        return self::OPERACAO_PADRAO_EMPRESA_ROTINA_TESTE_UUID;
    }
}
