<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\FormatsLancamento;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\HandlesLancamentoPersistence;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;

class CreateLancamentoPorContaAction
{
    use FormatsLancamento;
    use HandlesLancamentoPersistence;

    public function __construct(
        private LancamentoRepository $lancamentoRepo,
        private EmpresaRepository $empresaRepo,
        private PessoaRepository $pessoaRepo,
        private HistoricoRepository $historicoRepo,
        private PlanoDeContaRepository $planoRepo,
    ) {
    }

    public function execute(array $payload): array
    {
        $empresaUuid = $this->resolveEmpresa($payload['empresa_uuid'] ?? null);
        $pessoaUuid = $this->resolvePessoa($payload['pessoa_uuid'] ?? null);

        $historicoUuid = null;
        if (!empty($payload['historico_uuid'])) {
            $historico = $this->historicoRepo->findByUuid($payload['historico_uuid']);
            if (!$historico) {
                throw new DomainException('Histórico não encontrado.');
            }
            $historicoUuid = $historico->uuid;
        }

        $detalhesData = null;
        if (!empty($payload['detalhes'])) {
            $detalhesData = $this->buildCustomDetalhesPayload(
                $payload['detalhes'],
                $historicoUuid,
            );

            $payload['valor'] = $detalhesData['valor_total'];
        }

        $lancamentoData = $this->buildLancamentoData(
            $payload,
            $empresaUuid,
            $pessoaUuid
        );

        if ($detalhesData) {
            $detalhes = $detalhesData['detalhes'];
        } else {
            $contaDebitoUuid = $this->resolvePlanoUuid($payload['conta_debito_uuid'] ?? null, 'Conta de débito');
            $contaCreditoUuid = $this->resolvePlanoUuid($payload['conta_credito_uuid'] ?? null, 'Conta de crédito');

            $detalhes = $this->buildDetalhesPayload(
                valor: $lancamentoData['valor'],
                historicoUuid: $historicoUuid,
                contaDebitoUuid: $contaDebitoUuid,
                contaCreditoUuid: $contaCreditoUuid,
            );
        }

        $lancamento = $this->lancamentoRepo->createWithDetalhes($lancamentoData, $detalhes);

        return ['data' => $this->formatLancamento($lancamento)];
    }
}
