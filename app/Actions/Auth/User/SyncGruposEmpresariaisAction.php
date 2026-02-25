<?php

namespace App\Actions\Auth\User;

use App\Repositories\Auth\UserRepository;

class SyncGruposEmpresariaisAction
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    /**
     * Sincroniza os grupos empresariais do usuário.
     *
     * @param string $id UUID do usuário
     * @param array  $grupoIds Array de UUIDs de grupos empresariais
     */
    public function execute(string $id, array $grupoIds): array
    {
        $user = $this->repository->findByIdOrFail($id);
        $user->gruposEmpresariais()->sync($grupoIds);

        return $user->load('gruposEmpresariais')->toArray();
    }
}
