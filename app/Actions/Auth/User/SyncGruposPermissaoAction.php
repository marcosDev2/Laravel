<?php

namespace App\Actions\Auth\User;

use App\Repositories\Auth\UserRepository;

class SyncGruposPermissaoAction
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    /**
     * Sincroniza os grupos de permissão do usuário.
     *
     * @param string $id UUID do usuário
     * @param array  $grupoIds Array de UUIDs de grupos de permissão
     */
    public function execute(string $id, array $grupoIds): array
    {
        $user = $this->repository->findByIdOrFail($id);
        $user->gruposPermissao()->sync($grupoIds);

        return $user->load('gruposPermissao.permissoes', 'gruposPermissao.permissoesDesign')->toArray();
    }
}
