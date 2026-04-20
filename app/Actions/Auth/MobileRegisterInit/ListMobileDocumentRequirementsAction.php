<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Repositories\Auth\MobileRegisterRepository;

class ListMobileDocumentRequirementsAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
    ) {
    }

    public function execute(?string $tipoPessoa = null): array
    {
        return $this->repository->listActiveRequirements($tipoPessoa)
            ->map(fn ($requirement) => [
                'uuid' => $requirement->uuid,
                'chave' => $requirement->chave,
                'nome' => $requirement->nome,
                'descricao' => $requirement->descricao,
                'tipo_pessoa' => $requirement->tipo_pessoa,
                'obrigatorio' => (bool) $requirement->obrigatorio,
                'ativo' => (bool) $requirement->ativo,
                'ordem' => $requirement->ordem,
            ])
            ->all();
    }
}
