<?php

namespace App\Services\Controladoria;

use App\Models\Controladoria\OperacaoPadrao;
use App\Models\Controladoria\OperacaoPadraoEmpresa;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use DomainException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class OperacaoPadraoEmpresaService
{
    public function __construct(
        private OperacaoPadraoEmpresaRepository $pivotRepo,
        private EmpresaRepository $empresaRepo,
        private HistoricoRepository $historicoRepo,
        private CentroDeCustoRepository $centroRepo,
    ) {
    }

    public function create(OperacaoPadrao $operacao, array $payload): OperacaoPadraoEmpresa
    {
        $empresa = $this->empresaRepo->findByUuid($payload['empresa_uuid'] ?? '');
        if (!$empresa) {
            throw new DomainException('Empresa não encontrada.');
        }

        $existing = $this->pivotRepo->findByOperacaoAndEmpresa($operacao->id, $empresa->id);
        if ($existing) {
            throw new DomainException('Operação padrão já vinculada à empresa.');
        }

        $attributes = $this->buildAttributes($payload);

        return $this->pivotRepo->create(array_merge($attributes, [
            'uuid' => (string) Str::uuid(),
            'operacao_padrao_id' => $operacao->id,
            'empresa_id' => $empresa->id,
        ]));
    }

    public function updateExisting(OperacaoPadrao $operacao, OperacaoPadraoEmpresa $pivot, array $payload): OperacaoPadraoEmpresa
    {
        if ($pivot->operacao_padrao_id !== $operacao->id) {
            throw new DomainException('Vínculo informado não pertence à operação.');
        }

        $attributes = $this->buildAttributes($payload);

        return $this->pivotRepo->update($pivot, $attributes);
    }

    public function syncFromPayload(OperacaoPadrao $operacao, array $payload): OperacaoPadraoEmpresa
    {
        $pivotUuid = $payload['uuid'] ?? null;
        if ($pivotUuid) {
            $pivot = $this->pivotRepo->findByUuid($pivotUuid);
            if (!$pivot) {
                throw new DomainException('Vínculo não encontrado.');
            }

            return $this->updateExisting($operacao, $pivot, $payload);
        }

        $empresaUuid = $payload['empresa_uuid'] ?? null;
        if (!$empresaUuid) {
            throw new DomainException('Empresa obrigatória para novos vínculos.');
        }

        $empresa = $this->empresaRepo->findByUuid($empresaUuid);
        if (!$empresa) {
            throw new DomainException('Empresa não encontrada.');
        }

        $existing = $this->pivotRepo->findByOperacaoAndEmpresa($operacao->id, $empresa->id);
        if ($existing) {
            return $this->updateExisting($operacao, $existing, $payload);
        }

        return $this->create($operacao, $payload);
    }

    public function delete(OperacaoPadrao $operacao, OperacaoPadraoEmpresa $pivot): void
    {
        if ($pivot->operacao_padrao_id !== $operacao->id) {
            throw new DomainException('Vínculo informado não pertence à operação.');
        }

        $pivot->delete();
    }

    private function buildAttributes(array $payload): array
    {
        $historico = $this->historicoRepo->findByUuid($payload['historico_uuid'] ?? '');
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        if (!$historico->conta_debito_id || !$historico->conta_credito_id) {
            throw new DomainException('Histórico precisa ter contas de débito e crédito.');
        }

        $centroId = null;
        if (!empty($payload['centro_de_custo_uuid'])) {
            $centro = $this->centroRepo->findByUuid($payload['centro_de_custo_uuid']);
            if (!$centro) {
                throw new DomainException('Centro de custo não encontrado.');
            }
            $centroId = $centro->id;
        }

        return [
            'historico_id' => $historico->id,
            'historico_conta_debito_id' => $historico->conta_debito_id,
            'historico_conta_credito_id' => $historico->conta_credito_id,
            'centro_de_custo_id' => $centroId,
            'ativo' => (bool) Arr::get($payload, 'ativo', true),
        ];
    }
}
