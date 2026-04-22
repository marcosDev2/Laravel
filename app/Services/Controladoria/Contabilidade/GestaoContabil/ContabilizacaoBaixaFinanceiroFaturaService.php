<?php

namespace App\Services\Controladoria\Contabilidade\GestaoContabil;

use App\Enums\HistoricoTipo;
use App\Models\Controladoria\Financeiro\GestaoFinaceira\FinanceiroFatura;
use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Services\Controladoria\EmpresaCadastroCompatibilityService;
use DomainException;

class ContabilizacaoBaixaFinanceiroFaturaService
{
    public function __construct(
        private readonly LancamentoService $lancamentoService,
        private readonly EmpresaCadastroCompatibilityService $compatibilityService,
    ) {
    }

    public function contabilizarBaixaDireta(
        FinanceiroFatura $fatura,
        float $valor,
        string $dataLancamento
    ): Lancamento {
        [$contaDebitoUuid, $contaCreditoUuid, $historicoUuid] = $this->resolveContasBaixa($fatura);

        return $this->lancamentoService->createFromContas([
            'uuid_pessoa' => $this->resolveUuidPessoa($fatura),
            'pessoa_uuid' => $fatura->pessoa_uuid,
            'historico_uuid' => $historicoUuid,
            'valor' => $this->normalizeValor($valor),
            'data_lancamento' => $dataLancamento,
            'documento' => $fatura->documento,
            'conta_debito_uuid' => $contaDebitoUuid,
            'conta_credito_uuid' => $contaCreditoUuid,
        ]);
    }

    public function estornarBaixaDireta(
        FinanceiroFatura $fatura,
        float $valor,
        ?string $dataLancamento = null
    ): Lancamento {
        [$contaDebitoUuid, $contaCreditoUuid, $historicoUuid] = $this->resolveContasBaixa($fatura);

        return $this->lancamentoService->createFromContas([
            'uuid_pessoa' => $this->resolveUuidPessoa($fatura),
            'pessoa_uuid' => $fatura->pessoa_uuid,
            'historico_uuid' => $historicoUuid,
            'valor' => $this->normalizeValor($valor),
            'data_lancamento' => $dataLancamento ?: now()->toDateString(),
            'documento' => $fatura->documento,
            'conta_debito_uuid' => $contaCreditoUuid,
            'conta_credito_uuid' => $contaDebitoUuid,
        ]);
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolveContasBaixa(FinanceiroFatura $fatura): array
    {
        $uuidPessoa = $this->resolveUuidPessoa($fatura);
        $historicoUuid = trim((string) ($fatura->historico_uuid ?? ''));
        if ($historicoUuid === '') {
            throw new DomainException('Fatura sem histórico não pode ser contabilizada na baixa.');
        }

        $contaFluxoUuid = trim((string) ($fatura->conta_fluxo_uuid ?? ''));
        if ($contaFluxoUuid === '') {
            throw new DomainException('Fatura sem conta de fluxo não pode ser contabilizada na baixa.');
        }

        $fatura->loadMissing('historico');
        $historico = $fatura->historico;

        if (!$historico) {
            throw new DomainException('Histórico da fatura não encontrado para contabilização da baixa.');
        }

        if (!$historico->conta_debito_uuid || !$historico->conta_credito_uuid) {
            throw new DomainException('Histórico da fatura precisa ter contas de débito e crédito para contabilização da baixa.');
        }

        $this->compatibilityService->assertHistoricoSupportsEmpresas($historico->uuid, [$uuidPessoa]);
        $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_debito_uuid, [$uuidPessoa], 'Conta de débito');
        $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_credito_uuid, [$uuidPessoa], 'Conta de crédito');
        $this->compatibilityService->assertPlanoSupportsEmpresas($contaFluxoUuid, [$uuidPessoa], 'Conta de fluxo', true);

        $tipo = HistoricoTipo::tryFrom((int) ($fatura->tipo ?? -1));
        if ($tipo === null) {
            throw new DomainException('Tipo da fatura inválido para contabilização da baixa.');
        }

        return match ($tipo) {
            HistoricoTipo::ENTRADA => [$contaFluxoUuid, (string) $historico->conta_debito_uuid, $historico->uuid],
            HistoricoTipo::SAIDA => [(string) $historico->conta_credito_uuid, $contaFluxoUuid, $historico->uuid],
        };
    }

    private function resolveUuidPessoa(FinanceiroFatura $fatura): string
    {
        $uuidPessoa = trim((string) ($fatura->uuid_pessoa ?? ''));

        if ($uuidPessoa === '') {
            throw new DomainException('Fatura sem uuid_pessoa não pode ser contabilizada na baixa.');
        }

        return $uuidPessoa;
    }

    private function normalizeValor(float $valor): float
    {
        $valor = round($valor, 2);

        if ($valor <= 0) {
            throw new DomainException('Valor da contabilização da baixa precisa ser maior que zero.');
        }

        return $valor;
    }
}
