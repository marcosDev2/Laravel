<?php

namespace App\Actions\Autorizacao\PermissaoDesign;

use App\Repositories\Autorizacao\PermissaoDesignRepository;

class DeletePermissaoDesignAction
{
    public function __construct(private readonly PermissaoDesignRepository $repository)
    {
    }

    public function execute(string $id): void
    {
        $design = $this->repository->findByIdOrFail($id);
        $design->delete();
    }
}
