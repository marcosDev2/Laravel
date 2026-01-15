<?php

namespace App\Actions\Controladoria\Historico;

use App\Models\Controladoria\Historico;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use DomainException;

class UpdateHistoricoAction
{
    public function __construct(
        private HistoricoRepository $repo,
        private EmpresaRepository $empresaRepo,
        private PlanoDeContaRepository $planoRepo
    ) {
    }

    public function execute(string $uuid, array $data)
    {
        $historico = $this->repo->findByUuid($uuid);
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        $empresaId = $historico->empresa_id;
        if (array_key_exists('empresa_uuid', $data)) {
            if ($data['empresa_uuid']) {
                $empresa = $this->empresaRepo->findByUuid($data['empresa_uuid']);
                if (!$empresa) {
                    throw new DomainException("Empresa não encontrada: {$data['empresa_uuid']}");
                }
                $empresaId = $empresa->id;
            } else {
                $empresaId = null;
            }
        }

        $contaDebitoId = $historico->conta_debito_id;
        if (array_key_exists('conta_debito_indice', $data)) {
            $contaDebitoId = null;
            if ($data['conta_debito_indice']) {
                $plano = $this->planoRepo->findByIndice($data['conta_debito_indice']);
                if (!$plano) {
                    throw new DomainException("Conta débito não encontrada: {$data['conta_debito_indice']}");
                }
                $contaDebitoId = $plano->id;
            }
        }

        $contaCreditoId = $historico->conta_credito_id;
        if (array_key_exists('conta_credito_indice', $data)) {
            $contaCreditoId = null;
            if ($data['conta_credito_indice']) {
                $plano = $this->planoRepo->findByIndice($data['conta_credito_indice']);
                if (!$plano) {
                    throw new DomainException("Conta crédito não encontrada: {$data['conta_credito_indice']}");
                }
                $contaCreditoId = $plano->id;
            }
        }

        $payload = [
            'empresa_id' => $empresaId,
            'conta_debito_id' => $contaDebitoId,
            'conta_credito_id' => $contaCreditoId,
        ];

        if (array_key_exists('descricao', $data)) {
            $payload['descricao'] = $data['descricao'];
        }
        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }
        if (array_key_exists('created_by', $data)) {
            $payload['created_by'] = $data['created_by'];
        }

        return $this->repo->updateByUuid($uuid, $payload);
    }
}
