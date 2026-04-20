<?php

namespace App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura;

use App\Enums\HistoricoTipo;
use App\Repositories\Controladoria\Financeiro\FinanceiroFaturaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Services\Controladoria\EmpresaCadastroCompatibilityService;
use DomainException;

class UpdateFinanceiroFaturaAction
{
    public function __construct(
        private readonly FinanceiroFaturaRepository $repository,
        private readonly EmpresaRepository $empresaRepository,
        private readonly EmpresaCadastroCompatibilityService $compatibilityService,
    )
    {
    }

    public function execute(array $data, string $uuid)
    {
        $fatura = $this->repository->findByUuidOrFail($uuid);

        if (array_key_exists('uuid_pessoa', $data) && !empty($data['uuid_pessoa'])) {
            $empresa = $this->empresaRepository->getByPessoaUuid((string) $data['uuid_pessoa']);
            $data['empresa_uuid'] = $empresa->uuid;
            $data['uuid_pessoa'] = $empresa->pessoa_uuid;
        }

        foreach ([
            'empresa_uuid',
            'pessoa_uuid',
            'historico_uuid',
            'categoria_financeira_uuid',
            'centro_custo_uuid',
            'conta_fluxo_uuid',
            'status_fatura_personalizado_uuid',
        ] as $key) {
            if (array_key_exists($key, $data) && empty($data[$key]) && !empty($fatura->{$key})) {
                unset($data[$key]);
            }
        }

        if (array_key_exists('tipo', $data) && $data['tipo'] !== null) {
            $data['tipo'] = HistoricoTipo::from((int) $data['tipo'])->value;
        }

        if (array_key_exists('adiantamento', $data)) {
            $data['adiantamento'] = (bool) $data['adiantamento'];
        }

        $empresaUuid = (string) ($data['empresa_uuid'] ?? $fatura->empresa_uuid);
        $empresaPessoaUuid = (string) ($data['uuid_pessoa'] ?? $fatura->uuid_pessoa);
        if ($empresaPessoaUuid === '' && $empresaUuid !== '') {
            $empresaPessoaUuid = $this->empresaRepository->getByUuid($empresaUuid)->pessoa_uuid;
        }

        if (!empty($data['historico_uuid'])) {
            $historico = \App\Models\Controladoria\Historico::query()->where('uuid', $data['historico_uuid'])->first();
            if (!$historico) {
                throw new DomainException('Histórico não encontrado.');
            }
            $this->compatibilityService->assertHistoricoSupportsEmpresas($historico->uuid, [$empresaPessoaUuid]);
            $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_debito_uuid, [$empresaPessoaUuid], 'Conta de débito');
            $this->compatibilityService->assertPlanoSupportsEmpresas($historico->conta_credito_uuid, [$empresaPessoaUuid], 'Conta de crédito');
        }

        if (!empty($data['centro_custo_uuid'])) {
            $this->compatibilityService->assertCentroDeCustoSupportsEmpresas($data['centro_custo_uuid'], [$empresaPessoaUuid]);
        }

        if (!empty($data['conta_fluxo_uuid'])) {
            $this->compatibilityService->assertPlanoSupportsEmpresas($data['conta_fluxo_uuid'], [$empresaPessoaUuid], 'Conta de fluxo', true);
        }

        $this->repository->update($fatura, $data);

        return $fatura->fresh()->load(['anotacoes', 'anexos']);
    }
}
