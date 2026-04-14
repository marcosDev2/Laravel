<?php
namespace App\Actions\Crm\QualificacaoSocio;

use App\Models\Crm\QualificacaoSocio;
use App\Repositories\Crm\QualificacaoSocioRepository;

class UpdateQualificacaoSocioAction
{
    public function __construct(
        private QualificacaoSocioRepository $repo
    ) {}

    public function execute(string $uuid, array $data): QualificacaoSocio
    {
        $qualificacaoSocio = $this->repo->findByUuidOrFail($uuid);

        $qualificacaoSocio->update([
            'codigo' => $data['codigo'],
            'nome' => $data['nome'],
            'ativo' => $data['ativo'],
        ]);

        return $qualificacaoSocio->fresh();
    }
}
