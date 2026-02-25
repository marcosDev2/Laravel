<?php

namespace App\Actions\Auth\User;

use App\Repositories\Auth\UserRepository;

class SyncPermissoesNegadasAction
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    /**
     * Sincroniza as permissões negadas do usuário.
     *
     * @param string $id UUID do usuário
     * @param array  $permissaoIds Array de UUIDs de permissões
     */
    public function execute(string $id, array $permissaoIds): array
    {
        $user = $this->repository->findByIdOrFail($id);
        $user->permissoesNegadas()->sync($permissaoIds);

        return $user->load('permissoesNegadas')->toArray();
    }
}
