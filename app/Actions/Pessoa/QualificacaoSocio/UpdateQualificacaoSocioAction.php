<?php
namespace App\Actions\Pessoa\QualificacaoSocio;

use App\Models\Pessoa\QualificacaoSocio;
use App\Repositories\Pessoa\QualificacaoSocio\QualificacaoSocioRepository;

class UpdateQualificacaoSocioAction
{
    public function __construct(
        private QualificacaoSocioRepository $repo
    ) {}

    public function execute(string $uuid, array $data): QualificacaoSocio
    {
        $qualificacaoSocio = $this->repo->findByUuidOrFail($uuid);

        $qualificacaoSocio->update([
            'nome' => $data['nome'],
            'ativo' => $data['ativo'],
        ]);

        return $qualificacaoSocio->fresh();
    }
}
