<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Repositories\Auth\AuthRepository;

class MePermissoesAction
{
    public function __construct(
        private readonly AuthRepository $repository,
    ) {
    }

    public function execute(User $user): array
    {
        return $this->repository->getMePermissoesData($user);
    }
}
