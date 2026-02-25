<?php

namespace App\Actions\Controladoria\Historico;

use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\FinanceiroCategoriaRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateHistoricoAction
{
    public function __construct(
        private HistoricoRepository $repo,
        private FinanceiroCategoriaRepository $financeiroCategoriaRepo,
        private OperacaoPadraoEmpresaRepository $operacaoPadraoEmpresaRepo,
        private EmpresaRepository $empresaRepo,
        private PlanoDeContaRepository $planoRepo
    ) {
    }

    public function execute(string $uuid, array $data)
    {
        $work = function () use ($uuid, $data) {
            // accept multiple input key variants: empresa_uuids, empresa_uuid (legacy), uuid_empresa
            if (isset($data['empresa_uuids'])) {
                $uuids = (array) $data['empresa_uuids'];
            } elseif (isset($data['empresa_uuid'])) {
                $uuids = (array) $data['empresa_uuid'];
            } elseif (isset($data['uuid_empresa'])) {
                $uuids = (array) $data['uuid_empresa'];
            } else {
                $uuids = [];
            }

            $uuids = array_values(array_unique(array_filter($uuids)));

            $empresaUuids = [];
            $missing = [];
            foreach ($uuids as $u) {
                $empresa = $this->empresaRepo->findByUuid($u);
                if (!$empresa) {
                    $missing[] = $u;
                    continue;
                }
                $empresaUuids[] = $empresa->uuid;
            }
            if (!empty($missing)) {
                throw new DomainException('Empresas não encontradas: ' . implode(', ', $missing));
            }

            $historico = $this->repo->findByUuid($uuid);
            if (!$historico) {
                throw new DomainException('Histórico não encontrado.');
            }

            if (array_key_exists('ativo', $data) && (bool) $data['ativo'] === false) {
                if ($this->financeiroCategoriaRepo->existsByHistoricoUuid($historico->uuid)) {
                    throw new DomainException('Não é possível inativar histórico vinculado a categoria financeira.');
                }

                if ($this->operacaoPadraoEmpresaRepo->existsByHistoricoUuid($historico->uuid)) {
                    throw new DomainException('Não é possível inativar histórico vinculado a operação padrão.');
                }
            }

            $contaDebitoUuid = $historico->conta_debito_uuid;
            if (array_key_exists('conta_debito_indice', $data)) {
                $contaDebitoUuid = null;
                if ($data['conta_debito_indice']) {
                    $plano = $this->planoRepo->findByIndice($data['conta_debito_indice']);
                    if (!$plano) {
                        throw new DomainException("Conta débito não encontrada: {$data['conta_debito_indice']}");
                    }
                    $contaDebitoUuid = $plano->uuid;
                }
            }

            $contaCreditoUuid = $historico->conta_credito_uuid;
            if (array_key_exists('conta_credito_indice', $data)) {
                $contaCreditoUuid = null;
                if ($data['conta_credito_indice']) {
                    $plano = $this->planoRepo->findByIndice($data['conta_credito_indice']);
                    if (!$plano) {
                        throw new DomainException("Conta crédito não encontrada: {$data['conta_credito_indice']}");
                    }
                    $contaCreditoUuid = $plano->uuid;
                }
            }

            $payload = [
                'conta_debito_uuid' => $contaDebitoUuid,
                'conta_credito_uuid' => $contaCreditoUuid,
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
            if (array_key_exists('tipo', $data)) {
                $payload['tipo'] = is_null($data['tipo']) ? null : (int) $data['tipo'];
            }

            $updated = $this->repo->updateByUuid($uuid, $payload);

            // synchronize empresas' ativo flags according to provided uuids
            $this->repo->syncEmpresasAtivo($updated, $empresaUuids);

            return $updated;
        };

        try {
            return DB::transaction($work);
        } catch (\RuntimeException $e) {
            return $work();
        }
    }
}
