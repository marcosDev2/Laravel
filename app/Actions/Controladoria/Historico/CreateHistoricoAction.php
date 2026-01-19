<?php

namespace App\Actions\Controladoria\Historico;

use App\Enums\HistoricoTipo;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use DomainException;
use Illuminate\Support\Str;

class CreateHistoricoAction
{
    public function __construct(
        private HistoricoRepository $repo,
        private EmpresaRepository $empresaRepo,
        private PlanoDeContaRepository $planoRepo
    ) {
    }

    /**
     * $data expected examples:
     * - single: ['empresa_uuid' => string|null, ...]
     * - multi: ['uuid_empresa' => [string,...], ...]
     * Supported keys: 'uuid_empresa' or 'empresa_uuid', 'descricao', 'conta_debito_indice', 'conta_credito_indice', 'created_by', 'ativo'
     */
    public function execute(array $data)
    {
        $uuids = null;
        if (!empty($data['empresa_uuids'])) {
            $uuids = $data['empresa_uuids'];
        }

        if ($uuids !== null && !is_array($uuids)) {
            $uuids = [$uuids];
        }

        $contaDebitoId = null;
        if (!empty($data['conta_debito_indice'])) {
            $plano = $this->planoRepo->findByIndice($data['conta_debito_indice']);
            if (!$plano) {
                throw new DomainException("Conta débito não encontrada: {$data['conta_debito_indice']}");
            }
            $contaDebitoId = $plano->id;
        }

        $contaCreditoId = null;
        if (!empty($data['conta_credito_indice'])) {
            $plano = $this->planoRepo->findByIndice($data['conta_credito_indice']);
            if (!$plano) {
                throw new DomainException("Conta crédito não encontrada: {$data['conta_credito_indice']}");
            }
            $contaCreditoId = $plano->id;
        }

        $basePayload = [
            'descricao' => $data['descricao'] ?? null,
            'tipo' => isset($data['tipo']) ? (int) $data['tipo'] : HistoricoTipo::GENERIC->value,
            'conta_debito_id' => $contaDebitoId,
            'conta_credito_id' => $contaCreditoId,
            'created_by' => $data['created_by'] ?? null,
            'ativo' => $data['ativo'] ?? true,
        ];

        // Normalize UUIDs -> empresa IDs
        $empresaIds = [];
        if ($uuids !== null) {
            foreach ($uuids as $empresaUuid) {
                $empresa = $this->empresaRepo->findByUuid($empresaUuid);
                if (!$empresa) {
                    throw new DomainException("Empresa não encontrada: {$empresaUuid}");
                }
                $empresaIds[] = $empresa->id;
            }
        }

        // Create single historico and attach empresas if provided
        $payload = array_merge($basePayload, [
            'uuid' => (string) Str::uuid(),
        ]);

        $historico = $this->repo->create($payload);

        if (!empty($empresaIds)) {
            // Prevent duplicates per empresa
            foreach ($empresaIds as $empresaId) {
                if ($this->repo->existsDuplicate($empresaId, $basePayload['descricao'], $basePayload['conta_debito_id'], $basePayload['conta_credito_id'])) {
                    throw new DomainException("Histórico já existe para a empresa id: {$empresaId}");
                }
            }

            $this->repo->attachEmpresas($historico, $empresaIds);
        }

        return $historico;
    }
}
