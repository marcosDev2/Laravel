<?php

namespace App\Actions\Auth;

use App\Repositories\Auth\UserRepository;

class SyncPermissoesDesignAction
{
    public function __construct(private readonly UserRepository $repository)
    {
    }

    public function execute(string $usuarioId, array $designUuids): array
    {
        $user = $this->repository->findByIdOrFail($usuarioId);

        // Sync adicionados a partir do grupo + remove os que não estão na requisição
        $user->permissoesDesign()->sync($designUuids);

        return [
            'uuid' => $user->uuid,
            'message' => 'Permissões de design sincronizadas com sucesso.',
            'designs_count' => $user->permissoesDesign()->count(),
        ];
    }
}

