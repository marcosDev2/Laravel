<?php

namespace App\Actions\Controladoria\Historico;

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
        // Normalize incoming company UUID(s). Support both 'uuid_empresa' and legacy 'empresa_uuid'.
        // If an explicit empty array is provided we treat it as "no uuids provided"
        // but as an explicit intent to create nothing (return an empty array).
        if (array_key_exists('uuid_empresa', $data) && is_array($data['uuid_empresa']) && count($data['uuid_empresa']) === 0) {
            return [];
        }
        if (array_key_exists('empresa_uuid', $data) && is_array($data['empresa_uuid']) && count($data['empresa_uuid']) === 0) {
            return [];
        }

        $uuids = null;
        if (!empty($data['uuid_empresa'])) {
            $uuids = $data['uuid_empresa'];
        } elseif (!empty($data['empresa_uuid'])) {
            $uuids = $data['empresa_uuid'];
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
            'conta_debito_id' => $contaDebitoId,
            'conta_credito_id' => $contaCreditoId,
            'created_by' => $data['created_by'] ?? null,
            'ativo' => $data['ativo'] ?? true,
        ];

        // If no company UUIDs provided, create a single historico with empresa_id = null
        if ($uuids === null) {
            $payload = array_merge($basePayload, [
                'uuid' => (string) Str::uuid(),
                'empresa_id' => null,
            ]);

            return $this->repo->create($payload);
        }

        // Create one historico per provided company UUID and return array of created records
        $created = [];
        foreach ($uuids as $empresaUuid) {
            $empresa = $this->empresaRepo->findByUuid($empresaUuid);
            if (!$empresa) {
                throw new DomainException("Empresa não encontrada: {$empresaUuid}");
            }

            // Prevent duplicate historico for this empresa
            if ($this->repo->existsDuplicate($empresa->id, $basePayload['descricao'], $basePayload['conta_debito_id'], $basePayload['conta_credito_id'])) {
                throw new DomainException("Histórico já existe para a empresa: {$empresaUuid}");
            }

            $payload = array_merge($basePayload, [
                'uuid' => (string) Str::uuid(),
                'empresa_id' => $empresa->id,
            ]);

            $created[] = $this->repo->create($payload);
        }

        return $created;
    }
}
