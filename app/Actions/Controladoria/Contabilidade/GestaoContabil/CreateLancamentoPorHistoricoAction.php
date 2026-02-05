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

class CreateLancamentoPorHistoricoAction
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

        $historico = $this->historicoRepo->findByUuid($payload['historico_uuid'] ?? '');
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        if (!$historico->conta_debito_uuid || !$historico->conta_credito_uuid) {
            throw new DomainException('Histórico precisa ter contas de débito e crédito.');
        }

        $lancamentoData = $this->buildLancamentoData(
            $payload,
            $empresaUuid,
            $pessoaUuid
        );

        $detalhes = $this->buildDetalhesPayload(
            valor: $lancamentoData['valor'],
            historicoUuid: $historico->uuid,
            contaDebitoUuid: $historico->conta_debito_uuid,
            contaCreditoUuid: $historico->conta_credito_uuid,
        );

        $lancamento = $this->lancamentoRepo->createWithDetalhes($lancamentoData, $detalhes);

        return ['data' => $this->formatLancamento($lancamento)];
    }
}
