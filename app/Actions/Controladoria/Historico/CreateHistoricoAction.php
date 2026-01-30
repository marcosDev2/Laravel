<?php

namespace App\Actions\Controladoria\Historico;

use App\Enums\HistoricoTipo;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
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
        // Normalize possible empresa uuid inputs (legacy keys supported)
        // Behavior:
        // - If caller provided an explicit empty array (e.g. ['uuid_empresa' => []]) -> treat as "no creations" -> return []
        // - If caller provided an empty string (e.g. ['uuid_empresa' => '']) -> treat as "no company" and create single historico
        $uuids = null;
        if (array_key_exists('uuid_empresa', $data)) {
            if (is_array($data['uuid_empresa'])) {
                $uuids = $data['uuid_empresa'];
            } elseif ($data['uuid_empresa'] !== '') {
                $uuids = $data['uuid_empresa'];
            }
        } elseif (array_key_exists('empresa_uuid', $data)) {
            if (is_array($data['empresa_uuid'])) {
                $uuids = $data['empresa_uuid'];
            } elseif ($data['empresa_uuid'] !== '') {
                $uuids = $data['empresa_uuid'];
            }
        } elseif (array_key_exists('empresa_uuids', $data)) {
            if (is_array($data['empresa_uuids'])) {
                $uuids = $data['empresa_uuids'];
            } elseif ($data['empresa_uuids'] !== '') {
                $uuids = $data['empresa_uuids'];
            }
        }

        if ($uuids !== null && !is_array($uuids)) {
            $uuids = [$uuids];
        }

        // If caller provided an explicit empty array of uuids, do not create records and return empty array
        if ($uuids !== null && is_array($uuids) && count($uuids) === 0) {
            return [];
        }

        $contaDebitoUuid = null;
        if (!empty($data['conta_debito_indice'])) {
            $plano = $this->planoRepo->findByIndice($data['conta_debito_indice']);
            if (!$plano) {
                throw new DomainException("Conta débito não encontrada: {$data['conta_debito_indice']}");
            }
            $contaDebitoUuid = $plano->uuid;
        }

        $contaCreditoUuid = null;
        if (!empty($data['conta_credito_indice'])) {
            $plano = $this->planoRepo->findByIndice($data['conta_credito_indice']);
            if (!$plano) {
                throw new DomainException("Conta crédito não encontrada: {$data['conta_credito_indice']}");
            }
            $contaCreditoUuid = $plano->uuid;
        }

        $basePayload = [
            'descricao' => $data['descricao'] ?? null,
            'tipo' => isset($data['tipo']) ? (int) $data['tipo'] : HistoricoTipo::ENTRADA->value,
            'conta_debito_uuid' => $contaDebitoUuid,
            'conta_credito_uuid' => $contaCreditoUuid,
            'created_by' => $data['created_by'] ?? null,
            'ativo' => $data['ativo'] ?? true,
        ];

        // Normalize UUIDs -> empresa IDs
        $empresaUuids = [];
        if ($uuids !== null) {
            foreach ($uuids as $empresaUuid) {
                $empresa = $this->empresaRepo->findByUuid($empresaUuid);
                if (!$empresa) {
                    throw new DomainException("Empresa não encontrada: {$empresaUuid}");
                }
                $empresaUuids[] = $empresa->uuid;
            }
        }

        // Create single historico and attach empresas if provided
        $payload = array_merge($basePayload, [
            'uuid' => (string) Str::uuid(),
        ]);

        $historico = $this->repo->create($payload);

        if (!empty($empresaUuids)) {
            // Prevent duplicates per empresa
            foreach ($empresaUuids as $empresaUuid) {
                if ($this->repo->existsDuplicate($empresaUuid, $basePayload['descricao'], $basePayload['conta_debito_uuid'], $basePayload['conta_credito_uuid'])) {
                    throw new DomainException("Histórico já existe para a empresa: {$empresaUuid}");
                }
            }

            $this->repo->attachEmpresas($historico, $empresaUuids);
        }

        return $historico;
    }
}
