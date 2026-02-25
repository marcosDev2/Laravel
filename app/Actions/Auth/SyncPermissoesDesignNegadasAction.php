<?php

namespace App\Actions\Auth;

use App\Repositories\Auth\UserRepository;

class SyncPermissoesDesignNegadasAction
{
    public function __construct(private readonly UserRepository $repository)
    {
    }

    public function execute(string $usuarioId, array $designUuids): array
    {
        $user = $this->repository->findByIdOrFail($usuarioId);

        $user->permissoesDesignNegadas()->sync($designUuids);

        return [
            'uuid' => $user->uuid,
            'message' => 'Negações de permissão de design sincronizadas com sucesso.',
            'negadas_count' => $user->permissoesDesignNegadas()->count(),
        ];
    }
}
