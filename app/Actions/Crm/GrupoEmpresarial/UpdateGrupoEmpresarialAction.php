<?php
namespace App\Actions\Crm\GrupoEmpresarial;

use App\Models\Crm\GrupoEmpresarial;
use App\Repositories\Crm\GrupoEmpresarial\GrupoEmpresarialRepository;

class UpdateGrupoEmpresarialAction
{
    public function __construct(
        private GrupoEmpresarialRepository $repo
    ) {}

    public function execute(string $uuid, array $data): GrupoEmpresarial
    {
        $grupoEmpresarial = $this->repo->findByUuidOrFail($uuid);

        $grupoEmpresarial->update([
            'nome' => $data['nome'],
            'ativo' => $data['ativo'],
        ]);

        return $grupoEmpresarial->fresh();
    }
}
