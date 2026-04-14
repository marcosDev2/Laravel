<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Repositories\Auth\MobileRegisterRepository;

class StoreMobileDocumentRequirementAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
    ) {
    }

    public function execute(array $data): array
    {
        $requirement = $this->repository->createRequirement([
            'chave' => $data['chave'],
            'nome' => $data['nome'],
            'descricao' => $data['descricao'] ?? null,
            'tipo_pessoa' => $data['tipo_pessoa'],
            'obrigatorio' => $data['obrigatorio'] ?? true,
            'ativo' => $data['ativo'] ?? true,
            'ordem' => $data['ordem'] ?? 0,
        ]);

        return $requirement->toArray();
    }
}
