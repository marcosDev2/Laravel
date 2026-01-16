<?php
namespace App\Actions\Pessoa\Classificacao;

use App\Models\Pessoa\Classificacao;
use App\Repositories\Pessoa\Classificacao\ClassificacaoRepository;
use App\Services\Pessoa\Classificacao\ClassificacaoValidator;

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
