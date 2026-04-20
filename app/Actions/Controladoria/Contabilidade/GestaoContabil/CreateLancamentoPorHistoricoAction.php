<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\FormatsLancamento;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\HandlesLancamentoPersistence;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Crm\PessoaRepository;
use App\Services\Controladoria\EmpresaCadastroCompatibilityService;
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
        private EmpresaCadastroCompatibilityService $compatibilityService,
    ) {
    }

    public function execute(array $payload): array
    {
        $empresaUuid = $this->resolveEmpresa($payload['uuid_pessoa'] ?? null);
        $empresaPessoaUuid = (string) ($payload['uuid_pessoa'] ?? '');
        $pessoaUuid = $this->resolvePessoa($payload['pessoa_uuid'] ?? null);

        $historico = $this->historicoRepo->findByUuid($payload['historico_uuid'] ?? '');
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        if (!$historico->conta_debito_uuid || !$historico->conta_credito_uuid) {
            throw new DomainException('Histórico precisa ter contas de débito e crédito.');
        }

        $this->compatibilityService->assertHistoricoSupportsEmpresas($historico->uuid, [$empresaPessoaUuid]);
        $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_debito_uuid, [$empresaPessoaUuid], 'Conta de débito');
        $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_credito_uuid, [$empresaPessoaUuid], 'Conta de crédito');

        $lancamentoData = $this->buildLancamentoData(
            $payload,
            $empresaUuid,
            $empresaPessoaUuid,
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
