<?php

namespace App\Actions\Autorizacao\PermissaoDesign;

use App\Repositories\Autorizacao\PermissaoDesignRepository;

class SyncGruposPermissaoDesignAction
{
    public function __construct(private readonly PermissaoDesignRepository $repository)
    {
    }

    public function execute(string $designId, array $groupIds): array
    {
        $design = $this->repository->findByIdOrFail($designId);

        $design->grupos()->sync($groupIds);

        return [
            'uuid' => $design->uuid,
            'slug' => $design->slug,
            'grupos_count' => $design->grupos()->count(),
            'message' => 'Grupos sincronizados com sucesso.',
        ];
    }
}
