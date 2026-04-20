<?php

namespace App\Actions\Controladoria\ParametroPorEmpresa;

use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Services\Controladoria\EmpresaCadastroCompatibilityService;
use DomainException;

class UpdateParametroPorEmpresaAction
{
    public function __construct(
        private ParametroPorEmpresaRepository $repo,
        private EmpresaRepository $empresaRepo,
        private EmpresaCadastroCompatibilityService $compatibilityService,
    )
    {
    }

    public function execute(string $uuid, array $data)
    {
        if (array_key_exists('uuid_pessoa', $data)) {
            $empresa = $this->empresaRepo->getByPessoaUuid($data['uuid_pessoa']);
            $data['empresa_uuid'] = $empresa->uuid;
            $data['uuid_pessoa'] = $empresa->pessoa_uuid;
        }

        $uuidPessoa = (string) ($data['uuid_pessoa'] ?? '');
        if ($uuidPessoa !== '' && !empty($data['conta_fluxo_uuid'])) {
            $this->compatibilityService->assertPlanoSupportsEmpresas($data['conta_fluxo_uuid'], [$uuidPessoa], 'Conta de fluxo', true);
        }

        $updated = $this->repo->updateByUuid($uuid, $data);

        if (!$updated) {
            throw new DomainException('Parâmetro por empresa não encontrado.');
        }

        return $updated;
    }
}
