<?php

namespace App\Actions\Auth\User;

use App\Models\User;
use App\Repositories\Auth\UserRepository;
use App\Services\Auth\UserEmpresarialScopeService;
use Illuminate\Support\Facades\DB;

class SyncGruposEmpresariaisAction
{
    public function __construct(
        private readonly UserRepository $repository,
        private readonly UserEmpresarialScopeService $userEmpresarialScopeService,
    ) {
    }

    /**
     * Sincroniza os grupos empresariais do usuário.
     *
     * @param string $id UUID do usuário
     * @param array  $grupoIds Array de UUIDs de grupos empresariais
     */
    public function execute(string $id, array $grupoIds): User
    {
        return DB::transaction(function () use ($id, $grupoIds) {
            $user = $this->repository->findByIdOrFail($id);
            $user->gruposEmpresariais()->sync(array_values(array_unique($grupoIds)));
            $this->userEmpresarialScopeService->pruneNegadasOutsideScope($user);

            return $user->fresh();
        });
    }
}
