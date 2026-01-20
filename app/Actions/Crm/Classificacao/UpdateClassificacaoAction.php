<?php
namespace App\Actions\Crm\Classificacao;

use App\Models\Crm\Classificacao;
use App\Repositories\Crm\Classificacao\ClassificacaoRepository;
use App\Services\Crm\Classificacao\ClassificacaoValidator;

class UpdateClassificacaoAction
{
    public function __construct(
        private ClassificacaoRepository $repo,
        private ClassificacaoValidator $validator
    ) {}

    public function execute(string $uuid, array $data): Classificacao
    {
        $classificacao = $this->repo->findByUuidOrFail($uuid);

        $classificacao->update([
            'nome' => $data['nome'],
            'ativo' => $data['ativo'],
        ]);

        return $classificacao->fresh();
    }
}
