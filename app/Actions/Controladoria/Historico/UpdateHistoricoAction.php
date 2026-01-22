<?php

namespace App\Actions\Controladoria\Historico;

use App\Models\Controladoria\Historico;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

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

            $empresaIds = [];
            $missing = [];
            foreach ($uuids as $u) {
                $empresa = $this->empresaRepo->findByUuid($u);
                if (!$empresa) {
                    $missing[] = $u;
                    continue;
                }
                $empresaIds[] = $empresa->id;
            }
            if (!empty($missing)) {
                throw new DomainException('Empresas não encontradas: ' . implode(', ', $missing));
            }

            $historico = $this->repo->findByUuid($uuid);
            if (!$historico) {
                throw new DomainException('Histórico não encontrado.');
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
            if (array_key_exists('tipo', $data)) {
                $payload['tipo'] = is_null($data['tipo']) ? null : (int) $data['tipo'];
            }

            $updated = $this->repo->updateByUuid($uuid, $payload);

            // synchronize empresas' ativo flags according to provided uuids
            $this->repo->syncEmpresasAtivo($updated, $empresaIds);

            return $updated;
        };

        try {
            return DB::transaction($work);
        } catch (\RuntimeException $e) {
            return $work();
        }
    }
}
