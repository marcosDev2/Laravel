<?php

namespace App\Actions\Auth\MobileRegisterInit;

use App\Repositories\Auth\MobileRegisterRepository;

class UpdateMobileDocumentRequirementAction
{
    public function __construct(
        private readonly MobileRegisterRepository $repository,
    ) {
    }

    public function execute(string $uuid, array $data): array
    {
        $requirement = $this->repository->findRequirementOrFail($uuid);
        $requirement = $this->repository->updateRequirement($requirement, $data);

        return $requirement->toArray();
    }
}
