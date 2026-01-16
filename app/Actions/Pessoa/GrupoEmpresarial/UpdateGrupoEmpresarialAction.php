<?php
namespace App\Actions\Pessoa\GrupoEmpresarial;

use App\Models\Pessoa\GrupoEmpresarial;
use App\Repositories\Pessoa\GrupoEmpresarial\GrupoEmpresarialRepository;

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
